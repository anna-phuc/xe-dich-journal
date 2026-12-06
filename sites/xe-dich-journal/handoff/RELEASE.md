# Release – Xê Dịch Journal (xe-dich-journal)

Trạng thái: bản WordPress đầy đủ đã APPROVED (REVIEW.md, review cuối). **Bản tĩnh ĐÃ xuất** (2026-12-05) vào
`static/xe-dich-journal/` bằng trình mirror Node dự phòng (`scripts/lib/static-mirror.mjs`, máy không có `wget`), đã kiểm bằng
Playwright (mục "Kiểm tra bản tĩnh"). Không cần cài `wget` nữa.

## Definition of Done
Chỉ tick khi đã có bằng chứng (nguồn trong ngoặc).

- [x] Mọi task T01–T09, T11 (gộp vào CR-01), T12–T14 và CR-01.1→6 xong. T10 bỏ theo CR-01 (BUILD-LOG, QC-REPORT vòng 3).
- [x] QC vòng 3 `GATE: PASS`, 0 bug. Playwright: 277 + 29 pass ở 375/768/1280/1920 (QC-REPORT).
- [x] Review: 0 Must/Blocker còn mở. RV-01→RV-07, RV-201→RV-210 đã đóng. Còn 2 Should, 2 Nit (RV-301→304) (REVIEW.md).
- [x] S3-AC1 Lighthouse mobile bài ≥ 90: Reviewer chạy lại được 97, QC 100 (REVIEW "Tự kiểm lại").
- [x] S3-AC2 đổi theme vẫn còn 6 điểm đến (wp-cli + curl, Builder/QC). Phần admin `edit.php` khi đang dùng theme khác = kiểm tay.
- [x] S3-AC3-CR01 bình luận tắt, form có honeypot, bẫy thời gian, rate limit (QC, Reviewer).
- [x] S3-AC4 RSS, sitemap, JSON-LD `Article`/`BreadcrumbList` parse được (Reviewer chạy lại). Rich Results Test thật = chưa.
- [x] S3-AC5 PHPCS exit 0 (Reviewer chạy lại).
- [x] C-01, C-04, C-05, C-06, C-07, C-08, C-10 (QC vòng 3; C-07 Reviewer chạy lại `check-php-log.sh` → PASS).
- [ ] C-02 Firefox/WebKit/Safari iOS: mới chạy Chrome.
- [ ] C-03 LCP < 2,5 s: ở local chưa chứng minh được (Reviewer đo 2,6 s, QC 1,88 s, xem RV-303). Đo PageSpeed thật sau khi deploy.
- [ ] C-09 mật khẩu quản trị mạnh và plugin bảo mật: plugin giới hạn đăng nhập + 2FA đã bật ở local (CR-02); mật khẩu mạnh + bật 2FA cho admin thật = việc khi lên hosting / kiểm tay.
- [ ] C-11 cài lại từ đầu trên máy sạch theo README: MANUAL.
- [x] README đầy đủ: cài lại, công cụ dev, data model, phần tự code, credit ảnh. Còn thiếu ảnh chụp và video (RV-302).
- [x] Case study nháp: `sites/xe-dich-journal/docs/CASE-STUDY.md` (số đo thật đánh dấu `[đo sau khi deploy]`).
- [x] Bản tĩnh `static/xe-dich-journal/`: 46 HTML (gồm 404.html), 99 tài nguyên, ~11 MB, 0 link localhost (mục "Kiểm tra bản tĩnh").
- [ ] Video demo bản đầy đủ.
- [x] CR-03.1 token thời gian qua `GET /wp-json/xdj/v1/form-token` cho 3 form trên trang cache (BUILD-LOG "CR-03"). Chờ QC nhanh.
- [x] CR-03.2 luật deny file nhạy cảm + tắt `WP_DEBUG_LOG` trên production: mục "CR-03 – khi deploy thật" bên dưới (người dùng làm trên hosting).
- [ ] Bản tĩnh xuất lại sau CR-03 (orchestrator làm sau QC; bản 2026-12-05 hiện có vẫn in stamp cũ trong form – vô hại vì form không chạy trên bản tĩnh).

## Hai bản
| Bản | Vị trí | Cách chạy / deploy | Ghi chú |
| --- | --- | --- | --- |
| WordPress đầy đủ | `sites/xe-dich-journal/` (code) + `runtime/xe-dich-journal/` (WordPress local, PHP 8.2 của LocalWP + SQLite), http://localhost:8883 | Từ gốc dự án: `bash scripts/setup-site.sh xe-dich-journal` → `bash scripts/serve.sh xe-dich-journal` (tab riêng) → `bash sites/xe-dich-journal/seed/setup.sh` → `bash sites/xe-dich-journal/seed/seed.sh` | Mọi tính năng chạy thật: 3 form, Inquiries, tìm kiếm. Email chỉ ghi ra `runtime/mail/xe-dich-journal/`. |
| Tĩnh (Vercel) | `static/xe-dich-journal/` (đã xuất 2026-12-05) | `bash scripts/static-export.sh xe-dich-journal` (có `wget` thì dùng wget, không có thì tự dùng `scripts/lib/static-mirror.mjs`) → Vercel, Root Directory `static/xe-dich-journal`, Framework Other | Không chạy: form liên hệ / nhận tin / báo giá, tìm kiếm, RSS `/feed/`, admin. Vẫn chạy: menu, mục lục, Copy link / Facebook share, motion. 46 HTML: 12 bài, 6 điểm đến + archive, 6 trang (gồm Home, Stories), 5 category, 3 region, 9 tag, 2 author (hư cấu), stories trang 2, 404. |

## Kiểm tra bản tĩnh (số trang, 0 link localhost, trang mở được, 404.html)
Đã kiểm 2026-12-05, xuất từ http://localhost:8883 (site đang chạy bằng `scripts/serve.sh`).

- **Lệnh:** từ gốc dự án `bash scripts/static-export.sh xe-dich-journal` (script tự tính đường dẫn, chạy từ thư mục nào cũng được).
  Máy không có `wget` → script gọi `node scripts/lib/static-mirror.mjs xe-dich-journal http://localhost:8883 static/xe-dich-journal ""`.
  Mirror: crawl từ `/` + mọi `<loc>` của `/wp-sitemap.xml` (đệ quy), header `X-Static-Export: 1`, chỉ GET, đồng thời 4, giới hạn 2000 trang;
  bỏ wp-admin, wp-login.php, wp-json, xmlrpc.php, feed, admin-ajax, URL có nonce/action/add-to-cart/logout, trang có query.
  Viết lại `http://localhost:8883` (dạng thường, `http:\/\/…` trong JSON, `http%3A%2F%2F…`) thành root-relative; có `STATIC_BASE_URL` thì
  canonical/shortlink/og:*/twitter:*/JSON-LD/sitemap/link chia sẻ dùng domain đó (đã thử với một domain mẫu rồi xuất lại bản tương đối).
  Chỉ tạo/ghi đè file trong `static/xe-dich-journal/`, không xóa file nào. Bảng ánh xạ URL → file: `static/xe-dich-journal/.mirror-map.json`.
- **Kết quả:** `static-mirror: 45 trang HTML, 99 tài nguyên, 10.9 MB, 0 chuyển hướng, 2.6s` · 0 link nội bộ lỗi khi crawl ·
  script in `✓ Đã xuất 46 trang` (45 + `404.html`), 0 link `localhost` còn sót. Tổng `du -sh` ≈ 11 MB (ảnh `wp-content/uploads` 9,1 MB, 76 file).
  Có đủ sitemap con (`wp-sitemap-*.xml`) và 2 file XSL, `robots.txt`, `404.html`. `node scripts/check-handoff.mjs xe-dich-journal review` → ✓.
- **Không chứa login quản trị:** 2 trang author là tác giả hư cấu (không phải administrator); grep login quản trị trong `static/` → không có
  (kiểm qua WP-CLI, không in giá trị).
- **Playwright (Chrome, server tĩnh tạm cổng 8890, giống Vercel: thư mục → `index.html`, không có → `404.html` mã 404):**
  `/`, `/three-days-in-hanoi/`, `/destinations/`, `/destinations/hanoi/`, `/contact/`, `/stories/page/2/` → 200; `/khong-ton-tai-xyz/` → 404
  với trang "Page not found". Mọi trang: 0 request tới `localhost:8883`, 0 request lỗi, 0 ảnh hỏng (đã cuộn hết trang cho ảnh lazy),
  CSS tải đủ, font Fraunces + Inter `loaded`, 0 lỗi console, có dải "Static preview…". Server tạm đã dừng sau khi kiểm.
- **Kiểm link toàn bộ bản tĩnh:** 158 URL nội bộ duy nhất (href/src/srcset/url()/action), chỉ 2 không trả 200 — đều là chủ đích:
  `/feed/` (link RSS, feed không xuất) và `/wp-admin/admin-post.php` (action của form).

**Không hoạt động trên bản tĩnh** (đúng như dải thông báo và README mục "Static copy (Vercel) – limits"):
- 3 form (liên hệ, nhận tin ở footer mọi trang, báo giá ở trang điểm đến): gửi POST tới `/wp-admin/admin-post.php` → trang 404/405 của Vercel,
  không lưu Inquiry, không có thông báo thành công.
- Tìm kiếm (`/?s=…`) chỉ hiện lại trang chủ; RSS `/feed/` → 404; không có REST API, admin, đăng nhập.
- Link chia sẻ Facebook trong HTML là đường dẫn tương đối khi xuất không có `STATIC_BASE_URL`; `share.js` dựng lại từ URL trang khi chạy,
  nên trên Vercel vẫn đúng. Xuất lại với `STATIC_BASE_URL` (bước 2) để canonical/og/sitemap tuyệt đối.

## Gói bàn giao (README, ảnh chụp, case study, video)
| Hạng mục | Trạng thái |
| --- | --- |
| `sites/xe-dich-journal/README.md` | Có (giới thiệu, stack, cài từ đầu, công cụ dev, data model, tính năng tự code, CR-01, bảo mật, đổi theme, giới hạn bản tĩnh, credit ảnh). |
| Ảnh chụp | Có trong `sites/xe-dich-journal/design/shots/` và `qa/artifacts/xe-dich-journal/`, nhưng **cả hai đều bị `.gitignore` loại**. Cần chép vào `sites/xe-dich-journal/docs/screenshots/` và nhúng vào README (RV-302). |
| Case study | `sites/xe-dich-journal/docs/CASE-STUDY.md` (nháp). Tóm tắt: blog du lịch code tay trên GeneratePress child theme + plugin dữ liệu. SEO tự viết (JSON-LD Article/BreadcrumbList), 3 form chống spam nhiều lớp lưu thành Inquiries riêng tư, motion tôn trọng reduced-motion. Lighthouse mobile bài từ 82 lên 97–100, A11y/SEO/BP 100, CLS 0, PHPCS 0 lỗi, 0 PHP warning, 306 test Playwright pass. PageSpeed thật `[đo sau khi deploy]`. |
| Video demo | Chưa có. Người dùng quay (bước 5). |
| Việc khi lên hosting thật (nếu có) | 4 plugin CR-02 đã bật (xem mục "Plugin CR-02 – khi deploy thật" bên dưới), SMTP do người dùng tự cấu hình, object cache hoặc cron thật cho transient (README). |

## Plugin CR-02 – khi deploy thật (người dùng, 2026-12-04)
Bản local đã bật và cấu hình `updraftplus`, `two-factor`, `limit-login-attempts-reloaded`, `wp-super-cache`
(`handoff/CHANGE-REQUEST-02.md`, `seed/setup.sh`). Cấu hình local cố ý an toàn cho máy dev; trên hosting thật cần đổi:

- **UpdraftPlus:** local đang `manual`, chỉ lưu trong `wp-content/updraft/`, không email. Trên hosting: đặt lịch (ví dụ files hằng tuần, database hằng ngày, giữ 4–7 bản), chọn một nơi lưu NGOÀI máy chủ (Google Drive/S3/… – bạn tự tạo/kết nối tài khoản), bật email báo cáo tới hộp thư của bạn, thử khôi phục một lần. Agent không tạo tài khoản lưu trữ.
- **Two Factor:** local không bắt buộc ai dùng 2FA (để QC đăng nhập tự động). Trên hosting: vào Users → Profile của tài khoản quản trị thật → bật TOTP (app xác thực) + lưu Backup Codes; làm tương tự cho mọi tài khoản có quyền sửa nội dung.
- **Limit Login Attempts Reloaded:** giữ chế độ local, ngưỡng mặc định. Local đặt `lockout_notify = log` và tắt digest để không có email; trên hosting có thể bật email khi bị khóa (Settings → Notify on lockout → Email) tới hộp thư của bạn. Không bắt buộc dùng cloud app (có đăng ký tài khoản).
- **WP Super Cache:** local chạy chế độ Simple (PHP phục vụ file cache) vì `php -S` không có mod_rewrite. Trên hosting Apache/LiteSpeed: Settings → WP Super Cache → Advanced → chọn "Expert" (mod_rewrite) → bấm "Update Mod_Rewrite Rules" (plugin ghi `.htaccess`); bật Compress pages nếu server chưa nén; giữ thời gian sống cache ≤ 3600 s (nonce form trong trang cache), giữ "Don't cache pages with GET parameters" và "Disable caching for logged in visitors". Có thể tắt header `X-WP-Super-Cache` (`$wpsc_served_header`) nếu không cần. Nginx: thêm rule theo tài liệu của plugin. Sau khi đổi, kiểm lại 3 form trên trang đã cache (`qa/tests/xe-dich-journal-cr02.spec.ts` trỏ vào URL thật nếu muốn).
- **Bản tĩnh:** request của `scripts/static-export.sh` (header `X-Static-Export: 1`) bỏ qua cache nhờ add-on `xdj-core/includes/wpsc-static-export.php` đăng ký trong `wp-content/wp-cache-config.php` (`$wpsc_plugins`). Nếu cấu hình WP Super Cache bị khôi phục mặc định, chạy lại `bash sites/xe-dich-journal/seed/setup.sh` trước khi xuất tĩnh.
- **Dữ liệu sinh ra ở local (không commit, nằm trong `runtime/`):** `wp-content/cache/`, `wp-content/updraft/`, `wp-content/wp-cache-config.php`, `wp-content/advanced-cache.php`, dòng `WP_CACHE`/`WPCACHEHOME` trong `wp-config.php`. Plugin tự tạo lại khi kích hoạt trên hosting.

## CR-03 – khi deploy thật: chặn file nhạy cảm, tắt debug log (người dùng làm trên hosting)
Ở local, `scripts/router.php` đã trả 403 cho các file dưới đây; hosting thật KHÔNG có router này, nên bạn phải tự thêm luật
tương đương. Chỉ áp cho bản WordPress đầy đủ: bản tĩnh trên Vercel không chứa các file này.

**Cần chặn:** dotfile (`wp-content/database/.ht.sqlite` – toàn bộ database SQLite, `.env`, `.git/`…; chừa `/.well-known/` cho chứng chỉ SSL),
`*.log` (gồm `wp-content/debug.log`), `*.sql`, `*.zip` (bản backup), `wp-config.php`, `readme.html`, `license.txt`, `xmlrpc.php`.

Apache / LiteSpeed – thêm vào ĐẦU file `.htaccess` ở thư mục gốc WordPress (trước khối `# BEGIN WordPress`; Apache 2.4):
```apache
# CR-03: chặn file nhạy cảm
RedirectMatch 403 /\.(?!well-known/)
<FilesMatch "^\.">
	Require all denied
</FilesMatch>
<FilesMatch "\.(log|sql|zip|sqlite)$">
	Require all denied
</FilesMatch>
<FilesMatch "^(wp-config\.php|readme\.html|license\.txt|xmlrpc\.php)$">
	Require all denied
</FilesMatch>
```

Nginx – trong khối `server { … }`, đặt TRƯỚC `location ~ \.php$` (Nginx dùng location regex khớp đầu tiên, nếu đặt sau thì
`wp-config.php` / `xmlrpc.php` sẽ bị chuyển cho PHP-FPM chạy):
```nginx
# CR-03: chặn file nhạy cảm
location ~ /\.(?!well-known/) { deny all; }
location ~* \.(log|sql|zip|sqlite)$ { deny all; }
location ~* ^/(wp-config\.php|readme\.html|license\.txt|xmlrpc\.php)$ { deny all; }
```

**Tắt debug log trên production** – trong `wp-config.php` của hosting (local đang bật `WP_DEBUG` + `WP_DEBUG_LOG` để kiểm C-07):
```php
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false );
```
Nếu thật sự cần log tạm thời, đặt `WP_DEBUG_LOG` là đường dẫn NGOÀI thư mục web (ví dụ `'<thư mục home>/logs/wp-debug.log'`), xong việc thì tắt lại.

**Kiểm sau khi deploy** (thay `<domain>`; mỗi lệnh phải ra 403 hoặc 404, không được 200):
```bash
for p in wp-content/database/.ht.sqlite .env wp-content/debug.log backup.zip dump.sql wp-config.php readme.html license.txt xmlrpc.php .git/config; do
  printf '%s ' "$p"; curl -s -o /dev/null -w '%{http_code}\n' "https://<domain>/$p"
done
```
Sau đó mở trang chủ, `/contact/`, một trang điểm đến và gửi thử form để chắc luật không chặn nhầm (`/wp-json/xdj/v1/form-token` phải trả 200).

**Bẫy thời gian của 3 form (CR-03.1):** trang có form lấy token thời gian qua `GET /wp-json/xdj/v1/form-token` (không cache).
Trên hosting: không chặn `/wp-json/` cho khách (plugin bảo mật / WAF nào chặn REST API công khai thì phải chừa route này) và
không để CDN cache `/wp-json/` (route đã trả `Cache-Control: no-store`). Khách tắt JavaScript vẫn gửi được; bản ghi có cờ
"Sent without JavaScript". Sau khi cập nhật plugin `xdj-core` lên hosting, bấm WP Super Cache → "Delete Cache" một lần để trang cache cũ
(còn stamp in sẵn) được tạo lại.

## Việc của bạn (người dùng) – Agent KHÔNG chạy các lệnh này
Chạy từ gốc dự án (thư mục chứa `scripts/` và `sites/`), theo đúng thứ tự.

**(0) Tùy chọn, nên làm trước khi push.** Nhờ Builder sửa RV-301 (thêm "Plugins" + "Time spent" vào trang About this project, bạn cho biết số giờ thật) và RV-302 (ảnh chụp trong README). Sau đó chạy lại `bash sites/xe-dich-journal/seed/seed.sh`.

**(1) (Đã làm 2026-12-05, chỉ cần chạy lại nếu nội dung đổi) Xuất bản tĩnh.** Không cần `wget`: script tự dùng trình mirror Node.
```bash
# tab riêng, để chạy suốt:
bash scripts/serve.sh xe-dich-journal
# tab khác:
bash scripts/static-export.sh xe-dich-journal          # phải báo ✓ (0 link localhost)
node scripts/check-handoff.mjs xe-dich-journal review   # không còn lỗi thiếu static/
# 1c) bản tĩnh không được chứa login quản trị (không in mật khẩu):
U="$(grep '^WP_ADMIN_USER=' sites/xe-dich-journal/.env | cut -d= -f2)"; grep -rIl -- "$U" static/xe-dich-journal && echo "✗ CÓ login quản trị" || echo "✓ không có login quản trị"
```

**(2) Git: email cá nhân, commit, push, tạo project Vercel.** Repo chưa có commit nào nên commit thẳng lên `main`.
```bash
git config user.name  "<tên hiển thị cá nhân>"
git config user.email "<email cá nhân>"        # không dùng email công việc
git status                                     # kiểm: không có .env, runtime/, vendor/, .claude/settings.local.json
git check-ignore -v sites/xe-dich-journal/.env runtime sites/xe-dich-journal/vendor
git add .gitignore README.md CLAUDE.md plan docs scripts shared qa templates evals sites/xe-dich-journal static/xe-dich-journal
git commit -m "feat(xdj): Xê Dịch Journal – WordPress build, docs and static export"
git remote add origin <URL repo GitHub của bạn>
git push -u origin main
```
- Vercel → Add New → Project → Import repo → **Root Directory = `static/xe-dich-journal`** → Framework Preset = **Other** → Build Command để trống → Deploy.
- Sau lần deploy đầu, xuất lại với domain thật rồi push lần 2:
```bash
STATIC_BASE_URL=https://<project>.vercel.app bash scripts/static-export.sh xe-dich-journal
git add static/xe-dich-journal
git commit -m "chore(xdj): static export with Vercel base URL"
git push
```

**(3) Đo thật trên link Vercel:** PageSpeed Insights (mobile) cho `/` và `/three-days-in-hanoi/`, và Rich Results Test cho `/three-days-in-hanoi/` (Article + BreadcrumbList). Ghi số vào `sites/xe-dich-journal/docs/CASE-STUDY.md` thay cho các chỗ `[đo sau khi deploy]`.

**(4) Kiểm tay admin và dọn dữ liệu test** (http://localhost:8883/wp-admin/, tài khoản trong `sites/xe-dich-journal/.env`):
- Admin → Inquiries: cột Type/Name/Email/Destination/Date, bộ lọc Type, meta box chỉ đọc (bản ghi #70/#71 chứa chuỗi XSS thử phải hiện dạng chữ), không có nút "Add New".
- Chuyển các bản ghi test `xdj_inquiry` #60–#100 (38 bản ghi), #102–#104 và #106–#108 (CR-02), #109–#110 (CR-03) và destination nháp "Test" (#7) vào Thùng rác.
  #110 (CR-03, gửi khi tắt JS) phải hiện dòng "Sent without JavaScript (no time check): yes" trong meta box.
- Users → Profile: đặt "Display name publicly as" khác login; đặt mật khẩu mạnh.
- S3-AC2 phần admin: Appearance → Themes → kích hoạt Twenty Twenty-Five → mở Destinations (vẫn có 6 mục) → kích hoạt lại "Xê Dịch Journal Child".

**(5) Quay video demo bản đầy đủ** (2–3 phút): trang chủ, một bài (mục lục, breadcrumb, Copy link), một điểm đến (gửi form báo giá → hiện mã tham chiếu), form liên hệ, Admin → Inquiries, bật "reduce motion" của hệ điều hành. Đăng chế độ unlisted rồi thêm link vào `sites/xe-dich-journal/README.md` (dải thông báo của bản tĩnh có nhắc tới video này).


## Xuất lại sau CR-03 (orchestrator, 2026-12-05)
- QC CR-03 `GATE: PASS` (bản ghi thử #109–#113). Orchestrator đọc lại `xdj_core_form_guard()`: nonce → honeypot → token (`hash_equals`, TTL 2 h) → ≥ 3 s; không token = `no_js`.
- `bash scripts/static-export.sh xe-dich-journal`: 46 HTML, 99 tài nguyên, ~10,9 MB, 0 link nội bộ lỗi; 0 chỗ chứa `form-token`, `localhost` hay đường dẫn tuyệt đối.
- Playwright (Chrome) qua server tĩnh tạm, 18 trang mẫu (Home, Contact, Hà Nội, 404, author/category/tag/region/destinations, bài) × 375/1280: tất cả OK (200, 1 H1, không tràn ngang, 0 request lỗi, 0 lỗi console).
- Backup mới: `backups/xe-dich-journal-20261205-0431.zip` (20 MB). Bản cũ trong `backups/` có thể xóa (người dùng tự làm).

GATE: PASS
