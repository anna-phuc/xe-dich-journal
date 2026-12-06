# Review – Xê Dịch Journal (xe-dich-journal)

## Review cuối (T09–T14)

Phạm vi: phần mới từ mục "Lượt T09, RV-210, T13, T14, T12" của BUILD-LOG.
- File mới: `xdj-child/inc/{breadcrumbs,share,performance}.php`, `assets/js/share.js`, `xdj-core/includes/patterns.php`, `tools/minify-css.mjs`, `composer.json`, `phpcs.xml.dist`.
- File sửa: `inc/setup.php` (favicon, cỡ ảnh, `xdj_child_stylesheet()`), `forms.php` (RV-210), `README.md`, trang About this project (rev 3), `seed/setup.sh`.
- Đổi tên 36 hàm (RV-04).

Đầu vào: PLAN `GATE: PASS`, QC-REPORT vòng 3 `GATE: PASS`. Site chỉ đọc: curl GET, WP-CLI `eval-file` chỉ đọc, chạy lại PHPCS và Lighthouse. Không POST, không đọc `.env`, không sửa code, không xuất bản tĩnh (máy chưa có `wget`).

### Checklist
| Mục | Kết quả | Ghi chú |
| --- | --- | --- |
| Bảo mật – share.js | Đạt | Không dùng `innerHTML`/`insertAdjacentHTML`/`document.write`. Chỉ gán `textContent`, `value`, `href`. `href` Facebook = hằng `https://www.facebook.com/sharer/sharer.php?u=` + `encodeURIComponent(url)`, trong đó `url` = `new URL(data-url, location)` và `data-url` qua `esc_url` ở server, nên không có XSS qua URL. Link mở tab mới có `rel="noopener"` và chữ ẩn "(opens in a new tab)". Không có script hay tracking của bên thứ ba. Chỉ enqueue trên `is_singular('post')`, `defer`. Không JS: href là permalink chưa mã hóa (`esc_url`). Builder cố ý để như vậy cho `static-export.sh` đổi host; hợp lệ với permalink `/%postname%/`. |
| Bảo mật – breadcrumb | Đạt | Label qua `esc_html`, URL qua `esc_url`, mục cuối là `<span aria-current="page">`, `nav[aria-label="Breadcrumb"]`. Đọc trail từ `xdj_core_breadcrumb_trail()` bọc `function_exists`. Tự kiểm: 5 URL (bài, điểm đến, region, category, trang) có đúng 1 nav và tên từng mục khớp JSON-LD `BreadcrumbList`; `/` và search không có nav. |
| Bảo mật – pattern | Đạt | `xdj_core_trip_info_box_markup()` `esc_html` từng label/giá trị/ghi chú. Chỉ dùng block core. `register_block_pattern` bọc `function_exists`. |
| Bảo mật – chung | Đạt | grep `/User[s]/`, tên máy, email cá nhân, login quản trị trong `README.md`, `seed/content`, `wp-content`, `docs` → 0 (bỏ `.env` và `vendor/`). `vendor/` nằm trong `.gitignore` của site. Không có khóa/mật khẩu. Không có login `admin`, `DISALLOW_FILE_EDIT` = true, 0 nội dung công khai do quản trị đứng tên (`eval-file`). |
| performance.php | Đạt | Không gỡ asset cần thiết. Giữ `main(.min).css`, `motion.js`, `share.js`, `quote.js`, `forms(.min).css`. Chỉ bỏ preset mặc định của core khỏi global styles ngoài admin; curl 7 URL thấy 0 biến `--wp--preset--color--(black\|vivid-red\|pale-pink)`. Không còn chỗ nào dùng các preset này (theo grep của Builder, tôi xem lại thấy hợp lý). Preload ảnh LCP dùng đúng `imagesrcset/imagesizes` của `<img>`, đặt sau meta viewport. Preload 3 font. A11y vẫn giữ: skip link `a.xdj-skip[href="#main"]` có trên trang, ảnh LCP không lazy, `font-display: swap`. Lighthouse A11y 100 (tôi chạy lại). Filter `wp_editor_set_quality` chỉ áp cho cỡ 720×480 JPEG. |
| tools/minify-css.mjs | Đạt | Script Node chỉ chạy lúc dev. Không file PHP nào gọi nó (grep `minify\|.mjs` trong `wp-content` chỉ thấy 1 comment). Runtime chỉ chọn `*.min.css` khi file min mới hơn hoặc bằng nguồn và `SCRIPT_DEBUG` tắt, nên nếu quên build lại thì rơi về file đọc được, không phục vụ CSS cũ. |
| Đổi tên 36 hàm (RV-04) | Đạt | Lấy mọi lời gọi `xdj_*(` so với mọi định nghĩa `function xdj_*` trong `wp-content` + `seed` → chỉ còn `$xdj_add(` (closure, không phải hàm). Mọi callback `add_action/add_filter` có định nghĩa. Mọi hàm còn lại đều là `xdj_core_*` (plugin) hoặc `xdj_child_*` (theme), không còn hàm `xdj_*` trần trong `wp-content`. Pattern đăng ký `ok`, theme `xdj-child` và plugin active, 20 URL của Builder + các URL tôi curl đều trả đúng mã. |
| phpcs.xml.dist | Đạt | Chỉ loại `vendor/`, `node_modules/`, `*.min.css`, `*.min.js`. Không loại rule nào, giữ nguyên `WordPress` + `PHPCompatibilityWP`, text domain `xdj`, prefix `xdj_`. Tôi chạy lại `"$WPP_PHP" vendor/bin/phpcs` → **exit 0**. Có 36 `phpcs:ignore` + 2 `phpcs:disable` (cũ); chỗ nào cũng có lý do, và tôi đã đối chiếu code ở các vòng trước. |
| Đúng spec / phạm vi | Đạt (RV-301 Should) | T09, T12, T13, T14 đủ file và bằng chứng. S3-AC1, AC4, AC5 tự động đạt; S3-AC2 phần wp-cli đạt (QC + Builder). Lệch: trang "About this project" thiếu "thời gian làm" và danh sách plugin (spec mục 1) → RV-301. |
| Ngôn ngữ & nội dung | Đạt (RV-302 Should) | Tiếng Anh, không Lorem, footer demo, ảnh có alt và credit trong README. README đầy đủ phần cài lại, công cụ dev, data model, bảng tính năng tự code. Thiếu mục ảnh chụp và link video, trong khi dải thông báo của bản tĩnh lại ghi "see the demo video in the README" → RV-302. |
| Chất lượng | Đạt | Không có debug code. Hàm ngắn, có docblock. `xdj_child_featured_query()` dùng chung cho preload và template (không truy vấn 2 lần). `check-php-log.sh` → PASS. |

### Tự kiểm lại (chạy lại, không tin QC)
| Tiêu chí | Lệnh | Kết quả |
| --- | --- | --- |
| S3-AC5 (PHPCS) | `"$WPP_PHP" vendor/bin/phpcs -q --report=summary` (từ `sites/xe-dich-journal`) | exit 0, 0 lỗi/cảnh báo. Khớp QC. |
| S3-AC1 (Lighthouse bài) | `npx lighthouse http://localhost:8883/three-days-in-hanoi/ --form-factor=mobile` (simulate, cùng cấu hình với QC) | **Perf 97 · A11y 100 · BP 100 · SEO 100 · LCP 2,6 s · CLS 0.** Đạt ≥ 90. Lưu ý: QC ghi 100 và LCP 1,88 s; tôi và Builder (97, 2,55 s) **không tái hiện được** con số đó → RV-303. |
| T09 | `eval-file`: `is_registered('xdj/trip-info-box')`; curl 7 URL so breadcrumb với JSON-LD | `ok`; 5/5 khớp, home và search không có nav. Khớp QC. |
| C-10 / T14 | curl `<head>` trang chủ | `link rel=icon` (SVG data URI + PNG 32) + `apple-touch-icon`. Khớp QC. |
| C-07 | `bash qa/scripts/check-php-log.sh xe-dich-journal` | ✓ PASS (log sạch sau khi orchestrator lưu trữ). |
| Dữ liệu | `eval-file` | 12 bài, 6 điểm đến publish + 1 nháp ("Test" #7), 38 bản ghi `xdj_inquiry` test (#60–#100), `default_comment_status` = closed. |

### Yêu cầu sửa (review cuối)
| Mã | Mức | File:dòng | Vì sao | Cách sửa | Trạng thái |
| --- | --- | --- | --- | --- | --- |
| RV-301 | Should | `seed/content/pages/05-about-this-project.md` | Spec mục 1 yêu cầu trang "Về dự án này" ghi rõ: mục tiêu, **plugin dùng**, phần tự code, **thời gian làm**. Trang có mục tiêu và phần tự code, nhưng không có thời gian làm, và chỉ liệt kê theme/font, chưa có plugin (GeneratePress là theme; local có SQLite Database Integration; Antispam Bee đã tắt; không có plugin SEO/form/share). | Thêm mục "Plugins" và "Time spent" (số giờ hoặc số phiên thật, người dùng xác nhận), tăng `rev: 4`, chạy `seed.sh`. Không chặn phát hành; nên làm trước khi push. | Mở |
| RV-302 | Should | `README.md` | README chưa có mục ảnh chụp và link video demo. Ảnh trong `design/shots/` bị `.gitignore` loại nên sẽ không lên repo. Dải thông báo của bản tĩnh ghi "see the demo video in the README". | Chép 2–4 ảnh (home, bài, điểm đến có form; 375 + 1280) vào `sites/xe-dich-journal/docs/screenshots/` và thêm mục "Screenshots". Thêm link video sau khi quay (xem RELEASE "Việc của bạn"). | Mở (một phần là việc của người dùng) |
| RV-303 | Nit | `handoff/QC-REPORT.md` (bảng Lighthouse) | Số Lighthouse của QC (bài 100, LCP 1,88 s; home 99) không tái hiện được trên cùng máy và cùng cấu hình (Reviewer: 97 / 2,6 s; Builder: 97 / 2,55 s, home 94 / 3,0 s). C-03 "LCP < 2,5 s" vì vậy **chưa được chứng minh** ở local. Server PHP built-in không có gzip nên số local chỉ để tham khảo. | Ghi trung vị nhiều lần đo trong QC-REPORT. Đo PageSpeed thật trên link Vercel và ghi vào case study. | Mở (đo sau deploy) |
| RV-304 | Nit | `xdj-child/theme.json` (preset font size) | Builder ghi nhận `var(--wp--preset--font-size--4xl/2xl)` không khớp slug WordPress sinh ra (`4-xl`, `2-xl`). Hiện không ảnh hưởng vì `main.css` tự đặt cỡ chữ. | Đổi tham chiếu sang `4-xl`/`2-xl` hoặc bỏ khỏi theme.json. | Mở |

Không có mục Must/Blocker. RV-201 → RV-210 và RV-04 đều đã đóng. **APPROVED bản phát hành** của bản WordPress đầy đủ. Bản tĩnh **chưa xuất** vì máy chưa có `wget`; RELEASE.md ghi lệnh để người dùng tự chạy.

### Kiểm tra cấu trúc (review cuối)
- `node scripts/check-handoff.mjs xe-dich-journal review` → báo đúng 2 lỗi dự kiến: thiếu `static/xe-dich-journal/index.html` và `404.html`. Lý do: `wget` chưa cài nên chưa chạy được `scripts/static-export.sh`, và orchestrator yêu cầu không tự xuất bản tĩnh. Hai lỗi này sẽ hết sau bước (1) trong "Việc của bạn" của RELEASE.md.

---


## Review mốc 2 (T05–T08 + CR-01)

### Re-review mốc 2 (sau "Vòng sửa mốc 2 (REVIEW)" trong BUILD-LOG.md)

Tôi xác minh độc lập: đọc lại toàn bộ `xdj-core/includes/forms.php` (799 dòng), `form-contact.php`, `form-newsletter.php`, `form-quote.php`,
`inquiries.php`, `xdj-child/template-parts/{newsletter,card-destination}.php`, `inc/toc.php`, `seed/content/pages/06-privacy-policy.md`.
Chỉ dùng curl GET và WP-CLI `eval-file` chỉ đọc (giả lập `$_POST`/`$_GET` trong bộ nhớ, không gọi handler, không ghi DB). Không POST, không sửa code.

| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| RV-201 | **Đã sửa** | Mọi chỗ đọc input của form đều đi qua 4 hàm có kiểm kiểu trước khi sanitize. `xdj_core_post()` chỉ nhận `is_string`. `xdj_core_post_list()` chỉ nhận mảng, bỏ phần tử không phải string, whitelist, bỏ trùng. `xdj_core_post_filled()` coi mảng ở honeypot là bot. `xdj_core_get()` chỉ nhận `is_string`. grep `$_POST\|$_GET` trong `form-*.php`: 0 chỗ đọc trực tiếp. `forms.php` chỉ còn 4 hàm trên và `REMOTE_ADDR` (`is_string` + `FILTER_VALIDATE_IP`). `eval-file` với `email[]`, `name[]`, `xdj_return[]`, `_xdj_nonce[]`, `xdj_ts[]`, `xdj_website[]`, `destination_id[]`, `interests=[[food],nature,bogus,nature,5]`, GET `xdj_token[]`/`xdj_form[]`/`xdj_ref[]`: **0 TypeError, 0 warning**. `post(email,sanitize_email)` = "", return URL = trang chủ, interests = `["nature"]`, honeypot mảng = true, form state rỗng. GET `/contact/?xdj_form=contact&xdj_status=error&xdj_token[]=x` và `?xdj_form[]=…&xdj_status[]=…` → 200. `check-php-log.sh` → PASS. |
| RV-202 | **Đã sửa** (lệch đề xuất, chấp nhận) | Cờ `xdj_core_form_trusted()` chỉ bật sau nonce + honeypot + chữ ký stamp (≤ 24 h). Khi cờ chưa bật, `xdj_core_form_fail()` chỉ redirect `xdj_err=expired`, không ghi gì. Chỉ lưu field đã biết, cắt theo maxlength, lỗi cắt 300 ký tự. Payload ≤ 8 KB (bỏ notes → message → mọi value). TTL 10 phút. `xdj_core_form_take_state()` xóa transient ngay lần đọc đầu. Có bộ đếm lỗi riêng `xdj_fl_<HMAC>`; vượt ngưỡng thì chỉ trả `xdj_err=limit`. Tôi chạy lại đúng các bước của `xdj_core_form_fail` (không `set_transient`) với 15 field × 200.000 ký tự 2 byte + 1 key lạ: key lạ bị bỏ, trước bước bỏ 12.756 B, sau bước bỏ **2.210 B**. Privacy rev 3 có câu "kept for up to ten minutes…" (curl `/privacy-policy/` thấy 1 lần). **Đánh giá lệch:** (a) Ngưỡng 60 thay 20. Worst case mỗi IP: 60 × ≤ 8 KB ≈ 480 KB mỗi 10 phút. Transient hết hạn mà không ai đọc thì nằm trong `wp_options` (autoload off) tới lượt cron `delete_expired_transients` hằng ngày, nên trần thực tế ≈ 144 cửa sổ × 480 KB ≈ **69 MB/ngày cho mỗi IP**, và phải có nonce + stamp hợp lệ (1 lần GET trang). Trước khi sửa là không giới hạn (tới `post_max_size` mỗi request) và không cần nonce. Mức còn lại chấp nhận được cho site portfolio. Lý do (một lượt spec QA tạo khoảng 33–40 lỗi/10 phút từ cùng IP) có bằng chứng. (b) Ca "< 3 s" giữ giá trị: rủi ro không tăng, vì nhánh lỗi validate vốn đã giữ giá trị với cùng các giới hạn, và kẻ gửi chỉ cần dùng stamp cũ hơn 3 s. Phần còn lại ghi thành RV-210 (Nit). |
| RV-203 | **Đã sửa** | `capability_type => array( 'xdj_inquiry', 'xdj_inquiries' )` + `xdj_core_inquiry_caps()`: mọi cap nguyên thủy map sang `manage_options`, `create_posts = do_not_allow`. `eval-file`: `mai.tran`, `daniel.ward` (author) → menu/read #74/delete #74 = no. Role editor không có `manage_options`. Admin → menu yes, read #74 yes, create no. |
| RV-204 | **Đã sửa** | curl `/` → "every Sunday. No spam, ever."; grep `unsubscribe` trong `wp-content`, `seed` → 0. Privacy Policy rev 3 (`06-privacy-policy.md:7, 28`) có trên site. "every Sunday" vẫn là lời hứa của một newsletter demo, và Privacy đã nói rõ "no newsletter is sent". Chấp nhận. |
| RV-205 | Đã sửa | `xdj_core_client_ip()`: `REMOTE_ADDR` + filter `xdj_core_form_client_ip`, kết quả phải qua `FILTER_VALIDATE_IP`, dùng chung cho cả 2 bucket. |
| RV-206 | Đã sửa | `xdj_core_form_current_url()` dùng `home_url( user_trailingslashit( $wp->request ) )` cho trang không singular. |
| RV-207 | Đã sửa | `form-quote.php:463` dùng `wp_specialchars_decode( get_post_field( 'post_title', …, 'raw' ), ENT_QUOTES )`. |
| RV-208 | Đã sửa | Chuỗi dịch là `'for %s'`, khoảng trắng nằm ngoài `__()`. `/destinations/` render `Get a quote<span class="screen-reader-text"> for Hanoi</span>`. |
| RV-209 | Đã sửa | (a) `/destinations/hanoi/?xdj_form=quote&xdj_status=sent&xdj_ref=XDJ-202699999` không hiện ref (cần `xdj_sig` HMAC + `hash_equals`). (b) `form-newsletter.php:95` kiểm rate limit trước `find_subscriber` (dòng 98). (c) Stamp cũ hơn `DAY_IN_SECONDS` → `expired`. (d) `/saigon-in-48-hours/`: 9 link TOC = 9 heading, 0 id trùng, 0 href gãy (`#xdj-i-chevron-down` là `<use>` của icon, không phải link). |

**Mục mới (Nit, không chặn):**

| Mã | Mức | File:dòng | Vì sao | Cách sửa | Trạng thái |
| --- | --- | --- | --- | --- | --- |
| RV-210 | Nit | `xdj-core/includes/forms.php` (`xdj_core_rate_key`, `xdj_core_form_fail`) | Hai giới hạn đều tính theo từng địa chỉ IP. Một máy có dải IPv6 /64 có vô số địa chỉ nên vượt được cả 2 bucket. Transient hết hạn mà chưa ai đọc chỉ được dọn bởi cron hằng ngày (worst case ≈ 69 MB/ngày/IP, xem RV-202). | Gộp IPv6 theo /64 trước khi băm, và thêm trần chung cho toàn site (vd. ≤ 500 `xdj_fs_*` mỗi 10 phút qua một transient đếm). Khi lên hosting thì bật object cache hoặc cron thật. | Mở (T12/T13) |

Kết luận re-review: RV-201 → RV-209 đã sửa, **0 Must/Should còn mở**, còn 1 Nit mới (RV-210). Nợ RV-04 (hàm `xdj_*` cũ) vẫn để cho T12.
APPROVED cho mốc T01–T08 + CR-01. Đây chưa phải bản phát hành: T09 và T12–T14, QC, review cuối và xuất bản tĩnh còn ở phía sau.


Phạm vi: T05 (6 bài mới), T06 (`xdj-core/includes/seo.php`), T07 (`xdj-child/inc/toc.php`, reading time), T08 (`inc/related.php`,
`template-parts/related-posts.php`) và phiếu `handoff/CHANGE-REQUEST-01.md` (CR-01.1 → CR-01.6). Không có Git, nên tôi đọc
toàn bộ file mới/sửa theo BUILD-LOG: `xdj-core/xdj-core.php`, `includes/{seo,comments,inquiries,forms,form-contact,form-newsletter,form-quote}.php`,
`assets/js/quote.js`; theme `functions.php`, `inc/{setup,toc,related,reading-time}.php`, `single.php`, `single-destination.php`,
`footer.php`, `front-page.php`, `template-parts/{newsletter,related-posts,card-destination,card-post}.php`, `assets/js/motion.js`,
phần motion/parallax của `main.css`; `seed/setup.sh`, `seed/seed.sh`, `seed/seed.php` (cơ chế `rev:` + shortcode), trang Privacy;
`scripts/mail-catcher.sh`; đoạn axe trong `qa/tests/common.spec.ts`.
Đầu vào: PLAN.md `GATE: PASS`, CHANGE-REQUEST-01.md `GATE: PASS`, QC-REPORT.md vòng 2 `GATE: PASS`. Site chỉ đọc: curl GET tới
http://localhost:8883 và WP-CLI đọc (`eval-file` chỉ đọc, file nằm ở scratchpad ngoài repo). Không POST, không đọc `.env`,
không sửa code. Đây là mốc giữa chừng: không xuất bản tĩnh, không viết RELEASE.md.

### Tóm tắt

Phần lớn bảo mật của form đã làm tốt. Có nonce riêng cho từng form, honeypot, bẫy thời gian có ký `wp_hash`, và giới hạn tần suất
theo HMAC của `REMOTE_ADDR` (không tin `X-Forwarded-For`, không lưu IP thô). PRG đi qua `wp_validate_redirect` và `wp_safe_redirect`.
Reply-To dùng `sanitize_email` và phải trùng với giá trị thô. CPT `xdj_inquiry` thật sự không public. Mọi output trong admin đều được escape.

Có 2 mục **Must**, đều nằm ở tầng nhận input chung (`forms.php`), và QC chưa thử tới:

1. Trường gửi lên dạng mảng (`email[]=x`) làm handler contact chết với **TypeError (fatal, HTTP 500)**. Các trường khác sinh PHP Warning.
   Bất kỳ khách vãng lai nào cũng gây ra được, không cần nonce.
2. Mỗi lần gửi lỗi đều ghi một transient chứa toàn bộ giá trị đã nhập, **kể cả khi nonce sai**. Giá trị không bị cắt độ dài, và lần gửi lỗi
   không bị tính vào giới hạn tần suất. Kết quả là ai cũng ghi được dữ liệu tùy ý vào `wp_options`, không giới hạn số lần.

SEO, mục lục, bài liên quan và motion đều đạt yêu cầu.

### Checklist
| Mục | Kết quả | Ghi chú |
| --- | --- | --- |
| Bảo mật – form | **Chưa đạt** (RV-201, RV-202) | **Đạt:** nonce `xdj_core_form_<type>` (nonce form khác bị từ chối), honeypot (`aria-hidden` + `tabindex=-1`, trả "sent" giả), time-trap ký HMAC (giả → coi là bot), < 3 s → lỗi. Rate limit: `REMOTE_ADDR` + `FILTER_VALIDATE_IP` → `hash_hmac('sha256', ip, wp_salt('nonce'))`, không đọc `X-Forwarded-For`. Đã kiểm DB: transient `xdj_rl_*` chỉ chứa `count/start`, 0 IP thô trong transient và meta inquiry. Validate/sanitize phía server, lỗi tiếng Anh. Hiển thị lại giá trị qua `esc_attr`/`esc_textarea`/`esc_html`; `xdj_ref` lọc bằng regex `^XDJ-\d{5,}$`. Header: Subject dùng tên đã qua `sanitize_text_field` (bỏ CR/LF), Reply-To qua `sanitize_email` + `is_email` + phải trùng raw. PRG 303 → `xdj_return` qua `esc_url_raw` + `wp_validate_redirect` (chỉ cùng host) + `wp_safe_redirect`. Không gửi mail cho khách. **Lỗi:** RV-201 (input mảng → fatal/warning), RV-202 (transient không giới hạn, ghi trước khi kiểm nonce). |
| Bảo mật – CPT `xdj_inquiry` | Đạt (RV-203 Should) | Cấu hình `public/publicly_queryable/show_in_rest/query_var/rewrite = false`, `exclude_from_search`, gỡ khỏi sitemap, `create_posts = do_not_allow`, trạng thái `private`, `post_author` 0. Curl khi đăng xuất (15 bản ghi #60–#74): `/?post_type=xdj_inquiry&p=60` 404, `/?p=60` 404, `/?page_id=60` 404, `/wp-json/wp/v2/xdj_inquiry(/60)` 404. Các URL sau rơi về trang chủ hoặc feed chính và không lộ gì: `/?xdj_inquiry=60`, `/?post_type=xdj_inquiry`, `…&feed=rss2`, `/?s=Linh`, REST search, sitemap. Meta box chỉ đọc dùng `esc_html` + `nl2br`; cột email dùng `is_email` + `esc_url('mailto:')`. Quyền admin: dùng cap của `post`, nên author/contributor vẫn thấy menu Inquiries; editor đọc được toàn bộ dữ liệu cá nhân (RV-203). |
| Bảo mật – chung | Đạt | grep `sk_`/`secret`/`password` trong `wp-content`, `seed` không ra kết quả. grep đường dẫn máy (`/User[s]/`) trong `sites/xe-dich-journal` (bỏ `.env`) không ra kết quả. Không có SQL tự viết. `scripts/mail-catcher.sh`: chỉ `cat` stdin vào `runtime/mail/<slug>/*.eml`, không có lệnh mạng; slug do `scripts/env.sh` truyền cố định. Việc `chmod +x` là hợp lý. |
| Đúng spec | Đạt | T05–T08 và CR-01.1→6 có đủ file và bằng chứng trong BUILD-LOG/QC. Lệch có chủ đích đều được ghi nguồn: T10 bỏ, T11 gộp vào CR-01, newsletter lưu bằng CPT thay option, trang điểm đến đổi bố cục. Không làm ngoài phạm vi (T09, T12–T14 chưa đụng). |
| SEO (T06) | Đạt | JSON-LD dùng `wp_json_encode(…, JSON_UNESCAPED_SLASHES \| JSON_UNESCAPED_UNICODE \| JSON_HEX_TAG)`: `<` `>` thành `<`/`>` nên dữ liệu không đóng được `</script>`, và không chèn HTML thô. Meta description/OG qua `xdj_core_plain_text` + `esc_attr`, search query lấy raw rồi escape một lần. `wp_robots` thêm `noindex, follow` cho search. Users sitemap chỉ có role author. |
| TOC / reading time (T07) | Đạt (RV-209 Nit) | Filter `the_content` ưu tiên 12 chỉ chạy khi `is_singular('post') && in_the_loop() && is_main_query() && get_the_ID() === queried`, nên không chạy ở feed, REST, excerpt của card khác. Chỉ chèn `id` vào thẻ mở, nội dung heading giữ nguyên, id `esc_attr`, chữ `esc_html`. Mục lục và id đến từ cùng một lượt duyệt. |
| Hiệu năng | Đạt | Related: 1 `WP_Query` cho mỗi danh sách (lần 2 chỉ chạy khi lần 1 rỗng), `no_found_rows`, `ignore_sticky_posts`, `update_post_thumbnail_cache`, không query trong vòng lặp. `quote.js` chỉ có trên `/destinations/<slug>/` (enqueue khi in form), `forms.css` chỉ có trên `/contact/` và trang điểm đến; `/`, `/destinations/`, bài, search không nạp (đã curl). `motion.js` 2.650 B, `defer`. `scroll`/`resize` dùng `{ passive: true }` + `requestAnimationFrame`. `prefers-reduced-motion` tắt reveal và parallax trong JS và tắt transition/transform trong CSS. Reveal không gắn vào hero/LCP. |
| Quy ước | Đạt | Mọi hàm mới đúng prefix: plugin `xdj_core_*`, theme `xdj_child_*` (RV-04 được tuân thủ). Hàm cũ `xdj_*` của T02/T03 vẫn là nợ RV-04. Text domain `xdj`, có `translators:`. Theme gọi hàm plugin bọc `function_exists()` (4 chỗ). Plugin không gọi hàm của theme. Enqueue qua `wp_enqueue_scripts`. Dữ liệu (CPT, form) nằm trong plugin. Seed vẫn idempotent: `rev:` chỉ làm mới một lần, shortcode chỉ chèn khi `! has_shortcode`. `setup.sh` deactivate Antispam Bee, không xóa. PHPCS chưa chạy (T12). |
| Chất lượng | Đạt | Không có `var_dump`/`print_r`/`error_log`/`console.log`. Helper dùng chung (`xdj_core_form_field`, guard, notify) nên 3 form không lặp code. Hàm dài nhất là `xdj_core_quote_handle` (~160 dòng), chấp nhận được nhưng có thể tách validate ra hàm riêng ở T12. |
| Ngôn ngữ & nội dung | Đạt (RV-204 Should) | Không có Lorem. Chuỗi form bằng tiếng Anh. Ảnh band Subscribe có credit trong README (`README.md:126-127`). Privacy Policy rev 2 nói rõ dữ liệu form và IP băm. Band Subscribe hứa "every Sunday / unsubscribe in one click" nhưng không có cơ chế đó (RV-204). |
| QA test | Không nới ngưỡng | `qa/tests/common.spec.ts:41-52`: chỉ thêm bước chờ các animation hữu hạn (`iterations !== Infinity`, tối đa 3 s) trước khi chạy axe. Bộ lọc vẫn là `serious`/`critical` và vẫn `toEqual([])`, không thêm `exclude`/`disableRules`. |

### Tự kiểm lại (chạy lại, không tin QC)
| Tiêu chí | Lệnh | Kết quả |
| --- | --- | --- |
| T06 / S3-AC4 | `curl` 3 bài (`three-days-in-hanoi`, `saigon-in-48-hours`, `eating-da-nang-under-15-a-day`) + `node` `JSON.parse` từng khối `application/ld+json`, đếm `meta name="description"` | Mỗi bài `Article + BreadcrumbList` (2 khối, parse được), đúng 1 meta description. Khớp QC. |
| T06 noindex | `curl -s "/?s=hanoi"` | `noindex, follow, max-image-preview:large`; `/` và bài không có noindex. Khớp QC. |
| T07 | Cùng script: đếm H2/H3 trong `.xdj-prose`, link trong `nav.xdj-toc`, id trùng, href không trỏ tới id nào | Hanoi 5 heading = 5 link; Saigon 9 = 9; Da Nang 2 heading → không có TOC. 0 id trùng, 0 href gãy, có "min read". Khớp QC. |
| S3-AC3-CR01 | `curl \| grep -ciE 'leave a (comment\|reply)\|id="respond"\|comment-form'`; `WP option get default_comment_status`; `curl -sI` X-Pingback; `/wp-json/wp/v2/comments` | 0 / `closed` / không có header / `[]`. Khớp QC. |
| CR-01 nền form – CPT không public | 15 URL GET khi đăng xuất (liệt kê ở checklist) + `WP post list --post_type=xdj_inquiry` | 15 bản ghi `private`, 0 lộ tên/email (các khớp `example.com` là placeholder `you@example.com` của form ở trang chủ). Khớp QC. |
| CR-01 rate limit / IP | `WP eval-file` (chỉ đọc): đọc `_transient_xdj_rl_*`, tìm `127.0.0.1`/`::1` trong transient và meta inquiry | 1 transient `{count:5,start:…}`, 0 IP thô. Khớp QC. |
| CR-01.6 / perf | `curl` 6 URL, đếm `quote.js`, `forms.css`, `motion.js` | Đúng phạm vi (xem checklist). |
| **Phát hiện mới** | `WP eval-file`: `sanitize_email( array('x') )`, `strval( array('x') )`; đếm `_transient_xdj_fs_*` | `TypeError: strlen(): Argument #1 ($string) must be of type string, array given`; Warning "Array to string conversion". DB đang có **69** transient `xdj_fs_*` (autoload off) do các lượt test lỗi để lại, bản lớn nhất 2.430 byte (message 2.001 ký tự lưu nguyên) → RV-201, RV-202. |

### Yêu cầu sửa (mốc 2)
| Mã | Mức | File:dòng | Vì sao | Cách sửa | Trạng thái |
| --- | --- | --- | --- | --- | --- |
| RV-201 | Must | `xdj-core/includes/forms.php:298-301` (`xdj_core_post`), `form-contact.php:140`, `forms.php:319`, `forms.php:121` | `xdj_core_post()` đưa thẳng `$_POST[$key]` vào sanitizer mà không kiểm kiểu. Hậu quả: (a) Contact gọi `sanitize_email()` với `email[]=x` gây **TypeError (fatal, 500)** trước cả bước kiểm nonce, nên khách vãng lai nào cũng gây được. (b) `xdj_return[]=x` đi qua `strval` → PHP Warning ở cả 3 form. (c) GET `?xdj_form=contact&xdj_status=error&xdj_token[]=x` ép `(string)` một mảng → Warning khi render trang Contact/điểm đến. Vi phạm C-07 (0 warning/notice với WP_DEBUG). Đã tái hiện bằng `eval-file`. Tôi không gửi request thật để khỏi làm bẩn `debug.log`. | Trong `xdj_core_post()`: `if ( ! isset( $_POST[ $key ] ) \|\| ! is_scalar( $_POST[ $key ] ) ) { return ''; }`. Ở `forms.php:121` kiểm `is_string( $_GET['xdj_token'] )` trước khi dùng. Thêm test Playwright/request: POST `email[]=x`, `xdj_return[]=x`, GET `xdj_token[]=x` → không 500, không có dòng mới trong `debug.log`, 0 bản ghi. | Đã sửa (re-review) |
| RV-202 | Must | `xdj-core/includes/forms.php:358-371` (`xdj_core_form_fail`), `forms.php:430-434, 447-449` (guard), `form-contact.php:138-147`, `form-quote.php:383-398`, `form-newsletter.php:83-91`, `forms.php:459-463` | Mỗi lần gửi lỗi đều `set_transient` toàn bộ `$values`. Cả nhánh **nonce sai** cũng ghi, nên kẻ tấn công không cần lấy trang. Giá trị chỉ được sanitize, không bị cắt độ dài: message/notes lưu nguyên tới `post_max_size`. Lần gửi lỗi không tính vào giới hạn tần suất (QC-obs-7). Kết quả: bất kỳ ai cũng ghi được dữ liệu tùy ý, không giới hạn, vào `wp_options` (phình DB, có thể làm cạn ổ). Dữ liệu cá nhân (tên/email/message) cũng nằm lại sau khi hết hạn cho tới khi cron dọn. Hiện có 69 bản như vậy. Privacy Policy không nhắc tới. | (1) Nonce sai, honeypot, timestamp giả: redirect với mã lỗi, **không** lưu giá trị (chỉ lưu `_form` hoặc không dùng transient). (2) Trước khi lưu, cắt từng giá trị theo giới hạn của trường (`mb_substr`: name 80, email 100, phone 20, message 2000, notes 1500). Interests chỉ giữ key hợp lệ. (3) Đếm cả lần gửi lỗi đã qua nonce, theo khóa băm riêng (vd. 20 lần/10 phút). Khi vượt thì không ghi transient nữa. (4) Đọc xong state thì `delete_transient` (dùng một lần). (5) Thêm 1 câu vào Privacy: giá trị nhập sai được giữ tối đa 10 phút để điền lại form. | Đã sửa (re-review) |
| RV-203 | Should | `xdj-core/includes/inquiries.php:61-63` | `capability_type => 'post'` nên mọi role có `edit_posts` đều thấy menu Inquiries (đã kiểm: `mai.tran` là author → `edit_posts` = yes, đọc #70 = no). Editor có `read_private_posts` nên đọc và xóa được mọi dữ liệu cá nhân. Phiếu CR yêu cầu "chỉ chủ site xem". | Dùng `capability_type => array( 'xdj_inquiry', 'xdj_inquiries' )` + `map_meta_cap`, rồi map các cap nguyên thủy (`edit_posts`, `edit_others_posts`, `read_private_posts`, `delete_posts`, `edit_private_posts`, `delete_private_posts`…) sang `manage_options`. Có thể làm bằng `'capabilities' => array( …, 'create_posts' => 'do_not_allow' )` hoặc filter `map_meta_cap`. Kiểm: author không thấy menu, admin vẫn thấy list và meta box. | Đã sửa (re-review) |
| RV-204 | Should | `xdj-child/template-parts/newsletter.php:23` | Band hứa "every Sunday. No spam, unsubscribe in one click." nhưng site không gửi newsletter và không có link hủy đăng ký. Đây là lời hứa sai về dữ liệu cá nhân, dù là site demo (Privacy viết "no newsletter is sent"). | Đổi câu cho khớp thực tế, vd. "Slow-travel notes from Vietnam and its neighbours. Ask us any time to remove your email." Hoặc thêm ghi chú demo. | Đã sửa (re-review) |
| RV-205 | Nit | `xdj-core/includes/forms.php:379-381` | Chỉ dùng `REMOTE_ADDR` là đúng (không tin header giả mạo được). Nhưng nếu lên hosting sau reverse proxy/CDN, mọi khách sẽ chung một khóa, và 5 lần gửi của bất kỳ ai sẽ khóa form của mọi người. | Thêm filter `xdj_core_form_client_ip` (mặc định `REMOTE_ADDR`) và ghi vào README/RELEASE: chỉ lấy IP từ header của proxy tin cậy khi biết chắc hạ tầng. | Đã sửa (re-review) |
| RV-206 | Nit | `xdj-core/includes/forms.php:54` | `home_url( add_query_arg( array() ) )` nối `REQUEST_URI` (đã có path) vào `home_url`. Cài WP trong thư mục con sẽ bị lặp path (`/blog/blog/...`), và form trên trang không singular sẽ quay về sai trang (vẫn cùng host nên không thành open redirect). | Dùng `set_url_scheme( 'http://' . $host . $request_uri )` hoặc `home_url( $wp->request )` + query đã lọc. | Đã sửa (re-review) |
| RV-207 | Nit | `xdj-core/includes/form-quote.php:464` (dùng ở 476, 505, 512, 515) | `get_the_title()` đã qua `wptexturize`, nên tên điểm đến có dấu nháy/gạch sẽ thành entity (`&#8217;`) trong Subject/thân email text/plain và tiêu đề bản ghi. | Dùng `wp_specialchars_decode( get_post_field( 'post_title', $destination_id ), ENT_QUOTES )` cho email. Tiêu đề bản ghi giữ chuỗi thô. | Đã sửa (re-review) |
| RV-208 | Nit | `xdj-child/template-parts/card-destination.php:52` | Chuỗi dịch có khoảng trắng đầu `' for %s'`, người dịch dễ làm mất. | Đặt khoảng trắng ngoài `__()` hoặc dùng `__( 'Get a quote for %s', 'xdj' )` cho toàn bộ nhãn ẩn. | Đã sửa (re-review) |
| RV-209 | Nit | `xdj-core/includes/forms.php:115-118, 440-449`; `form-newsletter.php:95-99`; `xdj-child/inc/toc.php:30` | (a) URL `?xdj_form=quote&xdj_status=sent&xdj_ref=XDJ-12345` hiện "Thank you… reference XDJ-12345" dù không có ai gửi (giả mạo nội dung nhẹ). (b) Email đã đăng ký thì trả "sent" trước khi kiểm rate limit, còn email mới thì bị "Too many…", nên khi bị giới hạn sẽ dò được email nào đã có. (c) Timestamp của bẫy thời gian không có hạn tối đa (nonce che phần lớn). (d) TOC chỉ giữ chỗ một danh sách id cố định, không tính id của phần tử khác trong nội dung. | (a) Chỉ hiện ref khi có transient ngắn hoặc chữ ký HMAC của ref. (b) Kiểm rate limit trước nhánh "đã có". (c) Từ chối stamp cũ hơn 24 h. (d) Quét `id="…"` trong `$html` trước khi sinh id. | Đã sửa (re-review) |

Không có mục Blocker. Còn mở: **2 Must**, 2 Should, 5 Nit. Nợ RV-04 (hàm `xdj_*` cũ) vẫn để cho T09/T12.

### Kiểm tra cấu trúc (mốc 2)
- Vòng đầu (gate `CHANGES_REQUESTED`): `node scripts/check-handoff.mjs xe-dich-journal review` → ✓. Re-review (gate `APPROVED`): script báo đúng 2 lỗi dự kiến là thiếu `static/xe-dich-journal/index.html` và `404.html`. Mốc giữa chừng, chưa có wget, orchestrator yêu cầu không xuất bản tĩnh và không viết RELEASE.md. Ngoài 2 lỗi đó script không báo gì khác.

---

## Review mốc 1 (T01–T04) – giữ nguyên để tra cứu


Phạm vi: không có Git, nên review bằng cách đọc toàn bộ file tự viết theo danh sách trong BUILD-LOG.md:
`wp-content/plugins/xdj-core/` (3 file PHP), `wp-content/themes/xdj-child/` (21 file PHP + `style.css`, `theme.json`,
`assets/css/main.css`, 4 font), `seed/` (`setup.sh`, `seed.sh`, `seed.php`, `content/*`, `images/*`), `README.md`.
Đầu vào: PLAN.md `GATE: PASS`, QC-REPORT.md vòng 1 `GATE: PASS`. Site local http://localhost:8883 chỉ đọc (curl GET,
WP-CLI chỉ đọc). Không đọc `.env`. Đây không phải bản phát hành: không xuất bản tĩnh, không viết RELEASE.md trong lượt này.

## Tóm tắt

Nền móng tốt: dữ liệu nằm đúng trong plugin, meta box có nonce + capability + sanitize, output gần như được escape
toàn bộ, không có SQL tự viết (an toàn với SQLite), không truy vấn trong vòng lặp, seed idempotent thật (đã kiểm:
29 mục có `xdj_seed_key`, 29 khóa duy nhất, 0 trùng). Vòng 1 có 2 mục **Must**: (1) bài nổi bật bị lặp lại trong lưới
"Latest stories" trên trang chủ (ghi chú của orchestrator **đúng**, đã xác minh trên site), (2) README lộ đường dẫn
tuyệt đối chứa tên tài khoản máy của người dùng và tên đăng nhập quản trị. Ở re-review cả hai đã được sửa
(xem mục "Re-review vòng 1").

## Checklist
| Mục | Kết quả | Ghi chú |
| --- | --- | --- |
| Bảo mật | Đạt (sau re-review) | Escape/sanitize/nonce/`current_user_can` đúng ở meta box (`xdj_can_save_meta_box`), có `auth_callback` cho meta REST. Không có khóa/mật khẩu trong code (grep `sk_`, `password`, `secret`: chỉ thấy `wp_generate_password()` ở seed và mẫu rỗng `.env.example`). Chỗ lộ tên đăng nhập quản trị (RV-02, RV-03) đã sửa. |
| Đúng spec / phạm vi | Đạt (sau re-review) | T01–T04 đủ file theo PLAN; CPT/taxonomy/4 meta đúng mô hình mục 3; 6 bài đúng danh sách [T04] mục 7. Các chỗ ngoài PLAN đều có lý do ghi rõ: trang "Stories" (đích của menu), email tác giả `@xe-dich-journal.test` (PLAN ghi `@example.com`; `.test` cũng là TLD dành riêng nên chấp nhận). Lệch môi trường (PLAN ghi LocalWP/MySQL, thực tế PHP built-in + SQLite) đã ghi trong BUILD-LOG. |
| Quy ước code | Đạt | Mọi hàm/hook/handle/menu/image size có tiền tố `xdj`; text domain `xdj` đầy đủ, có `translators:`; enqueue qua `wp_enqueue_scripts`; CPT/taxonomy/meta nằm trong `xdj-core`. Theme không gọi hàm nào của plugin nên tắt plugin không gây fatal (lỗi của `get_terms('region')` được chặn bằng `is_wp_error`, `get_post_type_archive_link` được ép `(string)`). Theme và plugin dùng chung không gian tên `xdj_` (RV-04, đã chuyển thành nợ kỹ thuật). |
| Chất lượng | Đạt | Hàm ngắn, có docblock. WP_Query luôn có `posts_per_page` + `no_found_rows`. Điểm đến được gom theo region bằng 1 truy vấn (term/meta cache do WP_Query nạp sẵn). Không còn `var_dump`/`print_r`/`error_log`/`console.log`. |
| Ngôn ngữ & nội dung | Đạt | `grep -ril lorem` rỗng; nội dung tiếng Anh thật, giọng tạp chí; footer demo đúng 1 lần; 11 ảnh Unsplash có alt, caption ghi nguồn và bảng nguồn trong README; tác giả hư cấu, 0 nội dung công khai do quản trị đứng tên. |
| Tự kiểm lại tiêu chí QC | Khớp QC | Xem mục "Tự kiểm lại" bên dưới (T03, T04 và trang chủ). |

## Điểm tốt
- `xdj-core/includes/meta-boxes.php`: một hàm guard dùng chung (nonce → bỏ autosave/revision → `edit_post`); `wp_unslash` + sanitize trước khi lưu; ô rỗng thì xóa meta; `xdj_sanitize_destination_id` chỉ nhận ID thuộc `destination`.
- `register_post_meta` có kiểu, `sanitize_callback`, `show_in_rest`, `auth_callback`; REST trả `meta` đúng (đã GET `/wp-json/wp/v2/destination`).
- Activation/deactivation chỉ flush rewrite, không xóa dữ liệu.
- Theme: `xdj_get_icon()` lọc tên icon theo danh sách trắng; `xdj_pagination()` đi qua `wp_kses` với danh sách thẻ tối thiểu; `card-*.php` chỉ cho phép `h2|h3`; ảnh thẻ `alt=""` và link ảnh `aria-hidden`/`tabindex=-1` (tiêu đề là link duy nhất cho trình đọc màn hình); ảnh LCP có `fetchpriority=high`, không lazy.
- Điểm móc cho các task sau đã có và đặt đúng chỗ: `xdj_breadcrumbs`, `xdj_before_post_content`, `xdj_after_post_content`, `xdj_after_post`, `xdj_after_destination`.
- Seed: tìm mục có sẵn theo `xdj_seed_key`/login/slug; mục trong thùng rác thì bỏ qua; slug trùng mà không có khóa thì chỉ cảnh báo, không đè; trang Privacy mặc định được dùng lại thay vì tạo bản sao; không có lệnh xóa nào; Markdown được `htmlspecialchars` trước khi chuyển thành block; `ROOT` tính tương đối từ vị trí script (không có đường dẫn tuyệt đối trong `seed/`).

## Tự kiểm lại (chạy lại, không tin QC)
| Tiêu chí | Lệnh | Kết quả |
| --- | --- | --- |
| T03 | `curl -s http://localhost:8883/ \| grep -c "<h1"`; `curl` `/destinations/`, `/khong-ton-tai/`, `/?s=test`; đếm dòng demo | 1 H1; 200; 404 + "Back to home" (1); 200; demo đúng 1 lần; có `meta viewport` (do GeneratePress in) |
| T04 | `WP post list --post_type=post --post_status=publish --format=count` / `destination` / `user list --role=author` | 6 / 6 / 2 |
| T04 (tác giả) | `WP eval` đếm post/page/destination/attachment công khai có `post_author` là quản trị | 0 |
| T04 (idempotent) | `WP eval` đếm `xdj_seed_key` trên post/page/destination/attachment | 29 mục, 29 khóa duy nhất, 0 trùng; menu Primary 10 mục, Footer 4; 4 region (không chạy lại seed vì lượt review chỉ đọc) |
| Ghi chú orchestrator | `curl -s / \| grep -o 'xdj-card__title"><a href="[^"]*"'` và H1 bài nổi bật | Vòng 1: **đúng**, bài nổi bật bị lặp → RV-01. Re-review: đã hết lặp. |
| Lộ tên quản trị | `curl -s "/?author=1"`, `/author/<login quản trị>/` | Vòng 1: 200, `<title>` và `<h1>` in tên đăng nhập quản trị → RV-03. Re-review: 404. |

## Yêu cầu sửa
| Mã | Mức | File:dòng | Vấn đề | Gợi ý sửa | Trạng thái |
| --- | --- | --- | --- | --- | --- |
| RV-01 | Must | `wp-content/themes/xdj-child/front-page.php:26-34` | Truy vấn "Latest stories" không loại bài nổi bật. Bài sticky cũng là bài mới nhất, nên `/three-days-in-hanoi/` hiện 2 lần ngay màn hình đầu (hero + thẻ 1). PLAN mục 2 tách "Bài nổi bật" và "Lưới 6 bài mới" thành 2 section khác nhau. | Thêm `'post__not_in' => wp_list_pluck( $xdj_featured->posts, 'ID' )` vào truy vấn, giữ `posts_per_page => 6`. Thêm test Playwright. | Đã sửa |
| RV-02 | Must | `README.md:28`, `README.md:37` | README công khai chứa đường dẫn tuyệt đối có tên tài khoản máy của người dùng (vi phạm CLAUDE.md luật 7) và tên đăng nhập quản trị. | Ghi "project root" thay cho đường dẫn tuyệt đối; bỏ tên đăng nhập; thay đường dẫn trong PLAN/BUILD-LOG bằng `<project-root>`. | Đã sửa |
| RV-03 | Should | `xdj-child/archive.php:19-23`; thiếu chốt chặn trong `xdj-core` | `/?author=1` và `/author/<login quản trị>/` trả 200 và in tên đăng nhập quản trị vào `<title>`/`<h1>`. | Thêm vào `xdj-core` hàm `template_redirect` trả 404 cho tác giả không có bài publish; người dùng đổi display name của quản trị. | Đã sửa (phần code) |
| RV-04 | Should | `xdj-child/inc/*.php`, `xdj-core/includes/*.php` | Theme và plugin cùng dùng không gian tên `xdj_`. T06 (JSON-LD BreadcrumbList) và T09 (breadcrumb hiển thị) có nguy cơ lặp logic, hai trail lệch nhau, hoặc lỗi `Cannot redeclare`. | Hàm mới đặt tên `xdj_core_*` / `xdj_child_*`; dựng trail một lần trong plugin, theme gọi qua `function_exists()`. | Nợ kỹ thuật T06/T09 |
| RV-05 | Nit | `xdj-core/includes/meta-boxes.php:72-83` | Dropdown "Related destination" liệt kê cả destination nháp/riêng tư của mọi người. | Chỉ lấy `publish` (thêm `private` khi user có `read_private_posts`); giữ lại lựa chọn hiện tại. | Đã sửa |
| RV-06 | Nit | `xdj-core/xdj-core.php:4`, `xdj-child/style.css:3` | `Plugin URI`/`Theme URI` trỏ `http://localhost:8883/…`. | Bỏ hoặc trỏ tới trang dự án ở T14. | Đã sửa |
| RV-07 | Nit | `xdj-child/template-parts/newsletter.php:17` | Form Subscribe `method="post"` chưa có handler; trên Vercel sẽ trả 405. | T11 nối vào `admin-post.php`; bản tĩnh ẩn form hoặc hiện thông báo. | Nợ kỹ thuật T11 |

## Nợ kỹ thuật / lưu ý cho T05–T14
- **T05**: bài 11 (e-visa) tạm dùng ảnh Hai Van Pass, cần ảnh hợp nội dung hơn. Menu trong `seed.php:451-511` chỉ được tạo một lần theo tên; `XDJ_SEED_UPDATE=1` không đồng bộ mục menu. Nếu `site.json` đổi menu thì cần cơ chế cập nhật (so theo `xdj_seed_key` trên menu item) hoặc ghi rõ trong README.
- **T06**: meta description lấy từ excerpt; trang Home (`page_on_front`) đã có excerpt, dùng cho trang chủ. Dùng chung trail theo RV-04. Đặt `noindex` cho trang tìm kiếm.
- **T06/T09 (RV-04)**: hàm mới đặt tên `xdj_core_*` (plugin) và `xdj_child_*` (theme). Dựng breadcrumb trail **một lần** trong plugin (`xdj_core_breadcrumb_trail(): array` gồm label + url). T06 dùng trail này cho JSON-LD `BreadcrumbList`. T09 render ở hook `xdj_breadcrumbs` và bọc lời gọi trong `function_exists()`. Review vòng sau sẽ kiểm: trail hiển thị khớp JSON-LD, không có hàm trùng tên giữa theme và plugin.
- **T07**: `xdj_reading_time()` đếm từ trên `post_content` cho từng thẻ, chấp nhận được với 12 bài. Mục lục nên chèn qua hook `xdj_before_post_content`; còn `id` cho H2/H3 thì thêm qua filter `the_content` (đúng PLAN). Nội dung seed đã có H2.
- **T08**: bài liên quan dùng `post__not_in` + `category__in` + `no_found_rows`. Bài theo điểm đến truy vấn `meta_key=xdj_destination_id`, mỗi trang một truy vấn, không đặt trong vòng lặp.
- **T10**: `comments_template()` hiện dùng `comments.php` của GeneratePress; form dùng placeholder thay cho label (QC-obs-3).
- **T11 (RV-07)**: form Subscribe/Contact nối vào `admin-post.php` (nonce, honeypot, sanitize, thông báo tiếng Anh). Trước khi xuất bản tĩnh, ẩn form hoặc thay bằng thông báo "chỉ hoạt động ở bản WordPress đầy đủ" (tránh POST trả 405 trên Vercel).
- **T12 (PHPCS)**: `xdj_meta_auth()` (`post-types.php:106`) có 2 tham số không dùng. Các khối `phpcs:disable` (template-tags.php:25, meta-boxes.php:135) nên đổi thành `phpcs:ignore` trên từng dòng.
- **T14**: danh mục "Uncategorized" (0 bài) vẫn còn. Destination #7 "Test" (draft, `post_author` 0) cần người dùng chuyển vào Thùng rác trước khi kiểm S3-AC2. Còn thiếu favicon. Cần kiểm việc đổi theme. RV-03: thêm điều kiện `'' !== get_option( 'permalink_structure' )` cho nhánh chặn `?author=N` (xem nhận xét bên dưới). Người dùng đổi "Display name publicly as" của tài khoản quản trị cho khác login.
- **QA**: thêm test Playwright cho RV-01 (H1 nổi bật không nằm trong lưới bài mới) và RV-03 (`/?author=1` trả 404, `/author/mai-tran/` trả 200).
- PLAN mục 1/T01/T12 vẫn mô tả LocalWP app + MySQL + đường dẫn `~/Local Sites`, trong khi môi trường thật là `runtime/` + SQLite. Nên nhờ Planner sửa câu chữ để README/T14 không làm theo nhầm.

## Re-review vòng 1 (sau "Vòng sửa 1 (REVIEW)" trong BUILD-LOG.md)

Tôi xác minh độc lập: đọc lại các file đã sửa (`xdj-child/front-page.php`, `xdj-core/xdj-core.php`,
`xdj-core/includes/author-privacy.php` (mới), `xdj-core/includes/meta-boxes.php`, `xdj-child/style.css`, `README.md`)
và chỉ gửi GET tới http://localhost:8883. Không chạy lại seed, không sửa code.

| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| RV-01 | Đã sửa | Trong `front-page.php`, `$xdj_latest` có `'post__not_in' => wp_list_pluck( $xdj_featured->posts, 'ID' )`, vẫn `posts_per_page => 6` và có chú thích. `curl -s /`: H1 nổi bật là `/three-days-in-hanoi/`; lưới "Latest stories" còn 5 thẻ (trekking-sapa, hoi-an, mekong-delta, luang-prabang, e-visa), không còn bài nổi bật. Trang chủ vẫn đúng 1 `<h1`. Lưới 5 thẻ chấp nhận được tới T05 (12 bài). |
| RV-02 | Đã sửa | README dòng 28 thành "project root (the folder that contains `scripts/` and `sites/`)". Bước 2 thành "creates an administrator account (credentials stored in `sites/xe-dich-journal/.env`, never committed)". `grep -rn` tìm đường dẫn tuyệt đối/tên máy/login quản trị trong `wp-content`, `seed`, `README.md` không ra kết quả. PLAN.md và BUILD-LOG.md đã dùng `<project-root>`. Login quản trị chỉ còn trong handoff nội bộ (BUILD-LOG, QC-REPORT, STATUS); người dùng tự quyết khi commit. |
| RV-03 | Đã sửa | Hàm `xdj_core_author_archive_404()` nằm trong plugin (đúng chỗ), chạy ở `template_redirect` ưu tiên 1: `set_404` + `status_header(404)` + `nocache_headers`, rồi gỡ `redirect_canonical` cho request đó. Kết quả curl: `/?author=1` 404 (không redirect, title "Page not found", 0 lần xuất hiện login quản trị); `/?author=2` 404; `/author/<login quản trị>/` 404; `/author/<login quản trị>/feed/` 404; `/?author_name=<login quản trị>` 404; `/author/nobody/` 404; `/author/mai-tran/` 200 (H1 "Mai Tran"); `/author/daniel-ward/` 200; `/wp-json/wp/v2/users/1` 401. |
| RV-05 | Đã sửa | `meta-boxes.php`: dropdown chỉ lấy `publish`, thêm `private` khi user có `read_private_posts`. Destination đang được gắn mà không còn publish vẫn nằm trong danh sách (`in_array` so sánh strict int với int, đúng), nên lưu lại không mất dữ liệu. Output vẫn qua `esc_attr`/`esc_html`/`selected()`. Giao diện meta box cần đăng nhập nên để QC kiểm. |
| RV-06 | Đã sửa | Đã bỏ `Plugin URI` (xdj-core.php) và `Theme URI` (style.css); `grep "localhost:8883/"` trong `wp-content` không ra kết quả. |
| RV-04 | Nợ kỹ thuật | Vòng này không sửa code. Quy ước đã ghi trong BUILD-LOG và mục nợ kỹ thuật T06/T09 ở trên. |
| RV-07 | Nợ kỹ thuật | Thuộc T11; xem mục nợ kỹ thuật ở trên. |

**Nhận xét RV-03 (chặn cả `/?author=N` của tác giả có bài):** hợp lý, giữ nguyên.
- `?author=N` là cách kinh điển để dò tài khoản theo ID.
- Với permalink `/%postname%/`, `get_author_posts_url()`, hộp tác giả và dòng meta bài luôn sinh URL đẹp `/author/<nicename>/`. URL này vẫn trả 200, nên không link nội bộ nào bị gãy.
- Bản tĩnh không bị ảnh hưởng vì crawler chỉ đi theo link nội bộ.
- `$_GET['author']` chỉ được `isset()`, không đọc giá trị, nên không cần sanitize.
- Đánh đổi duy nhất: nếu sau này đổi permalink về "Plain", link tác giả sẽ có dạng `?author=N` và trả 404. Cách tránh là thêm điều kiện permalink (Nit, đã ghi vào T14).

**Nhật ký PHP:** `bash qa/scripts/check-php-log.sh xe-dich-journal` → "✓ C-07 PASS – chưa có debug.log". Orchestrator đã đổi tên log cũ
thành `debug-archived-20261204-before-fix-round.log` (không xóa). Log cũ có 4 Parse error do lệnh `wp eval` gõ sai và 1 warning
`wp_update_themes` khi offline; các dòng này không đến từ code site.

**Tự kiểm lại sau vòng sửa:** `/` và `/three-days-in-hanoi/` trả 200, trang chủ có 1 H1, `/author/mai-tran/` trả 200. Số liệu T04
không đổi vì vòng sửa không động vào seed.

## Kiểm tra cấu trúc
- Vòng 1 (gate `CHANGES_REQUESTED`): `node scripts/check-handoff.mjs xe-dich-journal review` → ✓.
- Re-review (gate `APPROVED`): script báo đúng 2 lỗi: thiếu `static/xe-dich-journal/index.html` và `404.html` (mục "Việc của bạn"
  chỉ có trong file mẫu `handoff/RELEASE.md`, chưa viết thật). Các lỗi này đúng như dự kiến:
  - APPROVED ở đây chỉ dành cho mốc giữa chừng T01–T04; site chưa xong (còn T05–T14).
  - Máy chưa có `wget` để xuất bản tĩnh.
  - Orchestrator đã yêu cầu không xuất bản tĩnh và không viết RELEASE.md trong lượt này.
  - Bản tĩnh và RELEASE.md sẽ làm ở lần review cuối, sau T14.
  - Ngoài các lỗi đó, script không được báo lỗi nào khác.

Kết luận: 0 mục Must còn mở. RV-01, RV-02, RV-03, RV-05, RV-06 đã sửa; RV-04, RV-07 chuyển thành nợ kỹ thuật cho T06/T09/T11.
APPROVED chỉ cho mốc T01–T04, không phải bản phát hành.
Gate mốc 1 (lịch sử): APPROVED – chỉ cho T01–T04. Gate mốc 2 vòng đầu (lịch sử): CHANGES_REQUESTED – 2; sau re-review: APPROVED cho T01–T08 + CR-01.
Review cuối (lịch sử gate): mốc 1 APPROVED → mốc 2 CHANGES_REQUESTED – 2 → APPROVED → review cuối APPROVED (bản WordPress đầy đủ; bản tĩnh chờ người dùng cài wget).

GATE: APPROVED
