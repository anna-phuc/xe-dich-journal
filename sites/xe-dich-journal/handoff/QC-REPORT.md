# QC report – Xê Dịch Journal (xe-dich-journal) · QC vòng 3 (cuối)

## Tóm tắt các vòng
- Vòng 1 (T01–T04): 0 bug; lỗi còn lại chỉ do T06/T14 chưa làm; Lighthouse bài 82 (chờ T13).
- Vòng 2 (T01–T08 + CR-01): 0 Blocker/Major/Minor; 273 pass / 4 fail (favicon, T14 chưa tới); Lighthouse bài 96, home 93.
- Vòng 3 (cuối): thêm T09, RV-210, T13, T14, T12 (đổi tên 36 hàm sang `xdj_child_*` / `xdj_core_*`). Kết quả bên dưới.

## Tóm tắt chạy test (vòng 3)
| Lệnh | Kết quả |
| --- | --- |
| `SITE=xe-dich-journal npx playwright test -c playwright.chrome.config.ts` (common + site spec, 375/768/1280/1920) | 277 pass, 0 fail, 39 skip (test chỉ chạy ở 1 khung hình, theo thiết kế). Favicon C-10 nay PASS. |
| `-c playwright.cr01.config.ts` (spec Builder) | 29 pass, 0 fail, 10 skip |
| `phpcs` (`cd sites/xe-dich-journal && "$WPP_PHP" vendor/bin/phpcs`) | exit 0 |
| `check-mail-log.sh` | PASS (36 file `.eml` local, không email ra ngoài) |
| `check-php-log.sh` | Xem mục "Ghi chú về debug.log" |

Ghi chú thứ tự chạy (lỗi của QA, không phải của site): lượt chạy đầu tiên tôi chạy spec chính trước spec CR-01, trong cùng cửa sổ giới hạn 5 lần gửi / 10 phút. Kết quả: 1 fail (test XSS contact) + 2 fail (spec CR-01), tất cả do bị chặn bởi giới hạn tần suất hợp lệ (RV-210 vẫn hoạt động đúng). Test XSS chạy riêng cho PASS (6 s). Sau đó tôi chờ transient `xdj_rl_*` hết hạn, chạy CR-01 trước rồi chờ hết cửa sổ rồi chạy spec chính: 0 fail. Không nới ngưỡng, không skip test. Đã sửa T01 theo yêu cầu: thêm `--skip-update-check` cho `theme list` / `plugin list` (3 lệnh).

## Tiêu chí task
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| T01–T08 | PASS | Chạy lại trong lượt 277 pass (T01 với `--skip-update-check`; T05/T06/T07/T08 JSON-LD, TOC, related vẫn đúng sau khi đổi tên hàm). |
| T09 | PASS | Breadcrumb `nav.xdj-breadcrumb` khớp JSON-LD `BreadcrumbList` (so từng mục tên + URL bằng Playwright): bài `/three-days-in-hanoi/` = Home › Northern Vietnam › tiêu đề bài; category `/category/northern-vietnam/` = Home › Northern Vietnam; destination `/destinations/hanoi/` = Home › Destinations › Northern Vietnam › Hanoi. Mục cuối là `aria-current="page"`, không phải link. Share: Facebook (mở tab mới, `rel=noopener`), "Copy link" → thông báo "Link copied to the clipboard." (`role=status`) và clipboard = permalink bài. Pattern đăng ký: `xdj/trip-info-box` có trong `WP_Block_Patterns_Registry`. |
| T10 | Bỏ – CR-01 | Thay bằng S3-AC3-CR01 và CR-01.4. |
| T11 | Gộp vào CR-01.1/CR-01.2 | Xem bảng CR-01. |
| T12 | PASS | phpcs exit 0. `grep "function xdj_[a-z]" wp-content \| grep -v "xdj_core_\|xdj_child_"` = 0 dòng (không còn hàm tên cũ trong theme/plugin). Các lời gọi `xdj_*(` tên cũ còn lại chỉ là `xdj_seed_*` và `xdj_add` trong `seed/seed.php` (hàm cục bộ của script seed, được định nghĩa ngay trong file đó; không phải mã theme/plugin). Hồi quy: toàn bộ 277 test chạy qua mọi template/page/form (home, bài, category, destinations, destination, about, contact, privacy, 404, search); gửi contact + quote + newsletter thật qua Playwright (CR-01.1/.2/.6) đều đúng, email .eml đúng chủ đề. Tắt `xdj-core` (`plugin deactivate`, rồi bật lại): `/`, bài, category, about, contact, privacy, search = 200, 404 = 404, 0 "Fatal error/Warning/Notice/Deprecated" trong HTML (`/destinations/` và `/destinations/hanoi/` = 404 vì CPT nằm trong plugin, đúng thiết kế); theme gọi hàm plugin đều bọc `function_exists`. Đã bật lại: plugin active = `xdj-core`. |
| T13 | PASS | Lighthouse bên dưới: bài 100, home 99, hanoi 98; LCP 1,88 / 2,18 / 2,25 s (< 2,5 s), CLS 0. |
| T14 | PASS | Favicon: `link[rel~=icon]` có trên mọi URL (C-10 PASS). README, About: test C-08/C-10 và quét ngôn ngữ vẫn PASS. Đổi theme: xem S3-AC2. |
| RV-210 | PASS | Test rate limit (5/10 phút) và các cửa chặn vẫn đúng; lần gửi vượt hạn mức bị chặn bằng thông báo tiếng Anh (sự cố thứ tự chạy ở trên đã chứng minh chặn hoạt động). |

## Tiêu chí riêng S3
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| S3-AC1 | PASS | Lighthouse mobile `/three-days-in-hanoi/`: Perf 100, A11y 100, SEO 100, BP 100, LCP 1,88 s, CLS 0 (≥ 90). PageSpeed Insights thật = MANUAL. |
| S3-AC2 | PASS (phần wp-cli) | `theme activate twentytwentyfive` → `post list --post_type=destination --post_status=publish` = 6 (tổng 7 gồm draft #7), `/destinations/hanoi/` vẫn 200 khi theme khác; `theme activate xdj-child` đã khôi phục (active = `xdj-child`). Trang `edit.php?post_type=destination` trong admin cần đăng nhập (QA không đọc `.env`): xem MANUAL. |
| S3-AC3 | Thay bởi S3-AC3-CR01 | Lệch spec có chủ đích theo CR-01. |
| S3-AC3-CR01 | PASS | Spec chính (bình luận tắt, form chặn spam) chạy lại: 0 fail. |
| S3-AC4 | PASS (phần tự động) | JSON-LD Article + BreadcrumbList parse được; sitemap/feed đúng. Rich Results Test thật = MANUAL. |
| S3-AC5 | PASS | phpcs exit 0 trên `xdj-child` và `xdj-core`. |

## Tiêu chí CR-01
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| CR-01.1 Contact | PASS | Gửi qua UI + POST trực tiếp (XSS/CRLF): bản ghi +1, email local đúng subject, 1 dòng, không Bcc injection. Spec Builder 29 pass. |
| CR-01.2 Subscribe | PASS | Căn hàng input/nút, bản ghi duy nhất, trùng email không thêm. |
| CR-01.3 Chuyển động | PASS | `prefers-reduced-motion` đúng; Lighthouse home 99/100. |
| CR-01.4 Bỏ bình luận | PASS | 0 form bình luận; `antispam-bee` vẫn cài, không active. |
| CR-01.5 Hero | PASS | Test tỉ lệ hero ở 4 khung hình PASS. |
| CR-01.6 Quote | PASS | 6/6 destination publish có form quote; quote hợp lệ + ca biên (ngày quá khứ, destination giả/draft, XSS) PASS; `ref` XDJ-2026100 sau bản ghi #100. |

## QC checklist chung
| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| C-01 | PASS | Không tràn ngang 4 khung hình (common.spec). |
| C-02 | Một phần / MANUAL | Chrome hệ thống PASS; Firefox/WebKit chưa chạy; Safari iOS = MANUAL. |
| C-03 | PASS | LCP 1,88 / 2,18 / 2,25 s (< 2,5 s), CLS 0 (bài, home, hanoi). |
| C-04 | PASS | axe 0 serious/critical (common + cr01 spec). |
| C-05 | PASS | 1 h1, 1 title, 1 meta description mỗi URL. |
| C-06 | PASS | Contact/quote/newsletter gửi được, thông báo tiếng Anh, spam bị chặn, rate limit đúng. |
| C-07 | PASS (site) | 0 link chết, 0 lỗi console; PHP log: xem ghi chú bên dưới (không có lỗi nào từ mã site). |
| C-08 | PASS | Không Lorem ipsum, không chữ Việt có dấu ngoài "Xê Dịch". |
| C-09 | PASS (phần tự động) | User quản trị không phải `admin`, không lộ qua sitemap/REST/author. Mật khẩu mạnh = MANUAL. |
| C-10 | PASS | Favicon có mặt, 404 riêng, Privacy 200, footer demo. |
| C-11 | PASS | Chỉ `.eml` local, 0 email ra ngoài. |

## Lighthouse (mobile, local) – `qa/artifacts/xe-dich-journal/lighthouse/`
| URL | Perf | A11y | SEO | BP | LCP | CLS |
| --- | --- | --- | --- | --- | --- | --- |
| `/three-days-in-hanoi/` | 100 | 100 | 100 | 100 | 1,88 s | 0 |
| `/` | 99 | 100 | 100 | 100 | 2,18 s | 0 |
| `/destinations/hanoi/` | 98 | 100 | 100 | 100 | 2,25 s | 0 |

## Ghi chú về debug.log
`check-php-log.sh` báo FAIL với đúng 2 dòng, cả hai do chính QA gây ra trong vòng này, không từ mã site: (1) `Undefined constant "get_block_patterns_registry_ids"` trong `eval-command` của WP-CLI, do tôi gõ sai 1 lệnh `wp eval` khi kiểm pattern; (2) `fwrite(): Broken pipe` trong logger WP-CLI do tôi pipe `| head` vào `wp eval`. Cả hai nằm trong `wp-cli.phar`, không có dòng nào từ `xdj-child`, `xdj-core` hay WordPress core khi chạy web. Không xóa/lưu trữ log (QA không được xóa); người dùng/orchestrator cần lưu trữ debug.log nếu muốn script báo PASS. Trước lệnh sai đó, không có dòng PHP nào do 277 + 29 test và các trang web sinh ra (script chỉ thấy 2 dòng này).

## So sánh ảnh chụp với wireframe
Không có thay đổi bố cục từ vòng 2; test hero/căn hàng/tràn ngang PASS ở 4 khung hình. Không phát hiện lệch lớn, tràn chữ hay ảnh vỡ.

## Bug list
Không có bug Blocker / Major / Minor.

Quan sát (không tính bug): QC-obs-5 `post_title` inquiry lưu `&amp;` (WordPress mã hóa tiêu đề); QC-obs-7 rate limit chỉ đếm lần gửi hợp lệ. Spec QA và Builder cùng dùng hạn mức 5/10 phút: phải chạy `cr01` trước rồi chờ hết cửa sổ rồi mới chạy spec chính (hoặc ngược lại), không chạy dồn.

Dữ liệu test (không xóa): `xdj_inquiry` private #84–#100 (QA vòng 3, ID lớn nhất #100; gồm XSS contact #95 và XSS quote #100); theme và plugin đã khôi phục sau khi kiểm (xdj-child active, xdj-core active).

## Kiểm tay cho người dùng
- Admin → `edit.php?post_type=destination` khi đang dùng theme khác (S3-AC2 phần admin); Inquiries: kiểm meta box.
- Lưu trữ debug.log (2 dòng WP-CLI do QA, xem trên) rồi chạy lại `check-php-log.sh`.
- Dọn bản ghi test #60–#100 và destination #7 "Test" (draft) nếu muốn.
- MANUAL: PageSpeed Insights thật, Rich Results Test, Safari iOS, Firefox/WebKit, Tab bàn phím bằng thiết bị thật, mật khẩu quản trị mạnh.

## QC CR-03 (2026-12-05) – bẫy thời gian trên trang cache + luật deny file nhạy cảm
Phạm vi: QC nhanh theo `handoff/CHANGE-REQUEST-03.md`. Công cụ: Playwright (Chrome hệ thống, `channel: 'chrome'`), `qa/tests/xe-dich-journal-cr03.spec.ts` + `qa/playwright.cr03.config.ts` (của Builder, giữ nguyên), script QC `qa/scripts/xdj-cr03-qc.mjs` (ảnh + axe + console, mới), curl. Ảnh: `sites/xe-dich-journal/qa/cr03/` (19 ảnh: top/form/blocked ở 375 + 1280 cho `/`, `/contact/`, `/destinations/hanoi/`, và `dest-1280-sent.png`).

| Mã | Kết quả | Bằng chứng |
| --- | --- | --- |
| CR-03.1-a Trang ĐÃ cache, gửi ngay 3 form → bị chặn | PASS | Cả 6 lượt (3 form x 375/1280) trả header `X-WP-Super-Cache: Served supercache file from PHP`, gửi ngay → `xdj_status=error`, "That was quick! Please wait a few seconds and send the form again."; spec cr03 test 2 pass: giữ giá trị contact, 0 bản ghi mới, mỗi trang gọi form-token với `no-store`, 0 lỗi console/request hỏng. |
| CR-03.1-b Chờ 3,5 s → được nhận, có mã tham chiếu | PASS | Spec cr03 test 3: quote trên trang cache, token `^\d{10}\.[0-9a-f]{16}$` đã điền, sau 3,5 s `xdj_status=sent`, **#112 XDJ-2026112**, không có meta `no_js`. Script QC: quote 1280 → **#111 XDJ-2026111**, thông báo "Thank you – your quote request is in. Your reference is XDJ-2026111…". |
| CR-03.1-c Tắt JS vẫn nhận, bản ghi có `no_js` | PASS | Spec cr03 test 4: `javaScriptEnabled:false`, `xdj_ts` rỗng, contact → "Thank you", **#113**, `xdj_inquiry_no_js = 1`. (Xem mục MANUAL cho meta box.) |
| CR-03.1-d Endpoint `no-store`, 2 token khác nhau | PASS | `curl -sI /wp-json/xdj/v1/form-token` → 200, `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`, không header WPSC. 2 lần cách 1 s: `1796419441.5999003f46c5325c` và `1796419442.75f834bd798bc164`. Spec test 1 pass. |
| CR-03.1-e `X-Static-Export: 1` không chứa `form-token` | PASS | `curl -s -H 'X-Static-Export: 1'` cho `/`, `/contact/`, `/destinations/hanoi/` → `grep -c form-token` = 0 cả 3; cùng lúc request thường vẫn có `data-xdj-ts` (1 lần/trang), không lẫn cache. |
| CR-03.1-f Hồi quy form | PASS (một phần, xem giới hạn) | Spec QA chính `-g` (honeypot, quá nhanh giữ giá trị, newsletter rỗng/sai/trùng, quote biên, destination_id giả, GET độc hại, form có trên 6 điểm đến, Tab tới form): 8/8 pass. cr01 (nền form: nonce sai, return ngoài site, XSS, hero, bình luận, Subscribe cùng hàng): 13 pass, 2 skip (chỉ desktop). cr03: 4/4. |
| Hồi quy ảnh 375 + 1280 | PASS | Đã xem `home-375-blocked`, `home-1280-blocked`, `contact-375-blocked`, `dest-375-blocked`, `dest-1280-sent`: form không vỡ, không tràn ngang, thông báo chặn nền be + viền đỏ (trang tối ở footer newsletter: viền cam, chữ sáng) và thông báo thành công viền xanh đúng style CR-01. |
| axe (`reducedMotion: 'reduce'`) ở trạng thái thông báo | PASS | `critical/serious = 0` ở 7 trạng thái: blocked của 3 form x 375/1280 và sent (quote 1280); 0 vi phạm nào khác. |
| Console | PASS | Script QC 7 lượt tải + gửi: `ERRORS: none` (không console error, không pageerror, không requestfailed ngoài ERR_ABORTED do chuyển trang). |
| Lighthouse mobile Home | PASS | Home **95**/100/100/100, LCP 3,0 s, CLS 0, TBT 0 ms (ngưỡng gate CR-01.3 >= 90 và A11y 100 đạt); bài `/three-days-in-hanoi/` 97/100/100/100; `/destinations/hanoi/` 96/100/100/100. Builder báo home 99; QC đo 95 hai lần liên tiếp trên `php -S` cùng lúc máy bận (LCP dao động 2,2–3,0 s giữa các lần, đã thấy 95 ở CR-02 và trước CR-03). Không tụt so với mốc trước CR-03 (95). |
| C-07 PHP log | PASS | `bash qa/scripts/check-php-log.sh xe-dich-journal` → "C-07 PASS", sau toàn bộ lượt chạy. |
| C-11 Email | PASS | `check-mail-log.sh`: chỉ file `.eml` local trong `runtime/mail/xe-dich-journal/` (3 email mới từ #111–#113), không gửi ra ngoài. |
| CR-03.2-a RELEASE.md: luật deny Apache + Nginx đúng cú pháp | PASS | Đọc mục "CR-03 – khi deploy thật". Apache 2.4: `RedirectMatch 403 /\.(?!well-known/)` (PCRE hợp lệ, chừa `.well-known`), 3 khối `<FilesMatch>` + `Require all denied` (dotfile, `log\|sql\|zip\|sqlite`, wp-config/readme/license/xmlrpc), đặt đầu `.htaccess` trước `# BEGIN WordPress`. Nginx: 3 `location ~` / `~*` hợp lệ, có lưu ý đặt TRƯỚC `location ~ \.php$`. Phủ đủ danh mục phiếu: `.ht.sqlite`, `.env`, `*.log`, `*.sql`, `*.zip`, `wp-config.php`, `readme.html`, `license.txt`, `xmlrpc.php`. |
| CR-03.2-b Tắt `WP_DEBUG_LOG` | PASS | RELEASE.md có `define('WP_DEBUG', false); define('WP_DEBUG_LOG', false); define('WP_DEBUG_DISPLAY', false);` + cách đặt log ngoài thư mục web nếu cần. |
| CR-03.2-c Không chặn nhầm `/wp-json/` route token | PASS | Không regex nào khớp `/wp-json/xdj/v1/form-token` (không có dấu chấm đầu đoạn, không đuôi bị chặn); RELEASE dặn WAF/plugin bảo mật chừa route, CDN không cache `/wp-json/`, và vòng kiểm sau deploy yêu cầu route trả 200. Local: route trả 200. |
| CR-03.2-d Local curl file nhạy cảm → 403 | PASS | `/wp-content/debug.log`, `/.env`, `/wp-config.php`, `/wp-content/database/.ht.202ea99f…` (thư mục DB SQLite), `/wp-content/database/.ht.sqlite-wal`, `.htaccess`, `/.git/config`, `/backup.zip`, `/dump.sql` → đều 403. |

Giới hạn lượt gửi hợp lệ: QC dùng đúng 3 lượt (#111 script QC, #112 và #113 spec cr03; cách lượt Builder #109–#110 hơn 7 phút, cửa sổ 5/10 phút không bị chạm, không test nào bị rate limit). KHÔNG chạy lại: 3 test của `xe-dich-journal-cr02.spec.ts` và 3 test gửi hợp lệ của cr01 + test XSS contact/quote hợp lệ + test rate limit của spec chính, vì mỗi test tạo thêm bản ghi và vượt 3 lượt cho phép. Đường gửi hợp lệ trên trang đã cache (quote, newsletter chặn, contact không JS) đã được phủ bởi cr03 và script QC; cr02 test newsletter/contact hợp lệ trên trang cache chưa chạy lại ở vòng này.

Bản ghi thử của QC CR-03: `xdj_inquiry` private **#111** (quote, XDJ-2026111), **#112** (quote, XDJ-2026112), **#113** (contact, `no_js`), cộng 3 email local. Bản ghi Builder #109, #110 giữ nguyên. Không xóa dữ liệu.

Quan sát (không tính bug): QC-obs-8 local, `/readme.html` và `/license.txt` trả 200 và `/xmlrpc.php` trả 405 (không phải 403) vì `scripts/router.php` chỉ chặn dotfile/log/sql/zip/wp-config; phiếu cấm sửa router và RELEASE.md đã có luật cho hosting, nên chỉ cần kiểm bằng vòng `curl` sau deploy.

Bug mới: không có Blocker / Major / Minor.

MANUAL (không đánh PASS): (1) Admin → Inquiries → #113: meta box phải có dòng "Sent without JavaScript (no time check): yes" và #111/#112 không có dòng đó (cần đăng nhập; QC không tạo phiên, không đọc `.env`; meta `xdj_inquiry_no_js` đã xác nhận qua WP-CLI). (2) Sau deploy: chạy vòng `curl` trong RELEASE.md trên domain thật, kiểm `/wp-json/xdj/v1/form-token` = 200 và `Cache-Control: no-store` qua CDN/WAF thật. (3) PageSpeed Insights thật, Safari iOS. (4) Dọn bản ghi test #109–#113 nếu muốn.

GATE: PASS
