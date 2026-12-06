# PLAN – Xê Dịch Journal (xe-dich-journal)

## 1. Mục tiêu, phạm vi, kỹ năng JD chứng minh

- Blog du lịch tối giản bằng tiếng Anh (en_US) cho khách quốc tế khám phá Việt Nam. Prefix `xdj_`, text domain `xdj`.
- Môi trường (người dùng đã đổi): chạy trong ứng dụng LocalWP, domain http://localhost:8883, thư mục `~/Local Sites/xe-dich-journal/app/public`, PHP 8.2, nginx, MySQL 8.0. KHÔNG dùng Docker/wp-env, KHÔNG dùng Git (không branch, không commit; cột "Commit gợi ý" ghi "không áp dụng"). Người dùng tự tạo site trong Local trước khi Builder bắt đầu T01.
- Theme cha GeneratePress + child theme code tay `xdj-child`; plugin dữ liệu `xdj-core` (CPT `destination`, taxonomy `region`, meta). Không page builder, Gutenberg thuần.
- Code tự viết nằm trong repo: `sites/xe-dich-journal/wp-content/themes/xdj-child/` và `sites/xe-dich-journal/wp-content/plugins/xdj-core/`; T01 nối vào site Local bằng symlink. File `sites/xe-dich-journal/.wp-env.json` không còn dùng (bỏ qua).
- WP-CLI: mọi lệnh viết dạng `bash scripts/wp.sh xe-dich-journal <lệnh wp>` chạy từ thư mục `<project-root>` (viết tắt `WP` bên dưới). Wrapper do orchestrator tạo (PHP + wp-cli.phar của Local).
- Email: Local bắt mọi email vào Mailpit cục bộ; dùng Mailpit làm bằng chứng email liên hệ/thông báo bình luận. Không gửi ra ngoài.
- Kỹ năng JD: Blog Website, Theme Customization (PHP): template hierarchy, CPT, hook, block pattern, schema, a11y/perf.
- Hai bản: WordPress đầy đủ ở Local (kiểm mọi tiêu chí) và bản tĩnh `static/xe-dich-journal/` cho Vercel, xuất từ http://localhost:8883 (Reviewer làm ở cuối, ngoài task Builder). Bình luận và form chỉ chạy ở bản đầy đủ.
- Footer mọi trang: "Portfolio demo website – not a real business".
- Brand (spec): nền trắng ngà, chữ đen than, điểm nhấn cam đất; tiêu đề serif lớn (Fraunces hoặc Lora), nội dung 18 px, dòng ≤ 70 ký tự. Màu/font chi tiết do Designer chốt trong `design.md`; Builder đọc trước T03.
- Ràng buộc phiên: Builder khoảng 90 phút. T01–T04 phải cho ra site chạy và nhìn được. T05 trở đi là nâng cao, làm ở phiên sau.

## 2. Trang

Permalink: `/%postname%/`. Slug tiếng Anh.

| Slug URL | Trang | Mục đích | Section theo thứ tự | CTA |
| --- | --- | --- | --- | --- |
| `/` | Home (front page, `front-page.php`) | Giới thiệu tạp chí, dẫn vào bài và điểm đến | 1) Header (logo, menu, tìm kiếm) 2) Bài nổi bật lớn (bài sticky) 3) Lưới 6 bài mới 4) Khối "Destinations" theo vùng (tên region + các điểm đến) 5) Đăng ký nhận tin 6) Footer | "Read the story", "Explore all destinations", "Subscribe" |
| `/<post-slug>/` | Single post | Đọc bài | Breadcrumb, chuyên mục, H1, tác giả + ngày + thời gian đọc, ảnh đại diện, mục lục (bài dài), nội dung, tag, nút chia sẻ, hộp tác giả, điểm đến liên quan, bài liên quan cùng chuyên mục, bình luận | Share, "Leave a comment" |
| `/category/northern-vietnam/` (và 4 chuyên mục còn lại) | Category archive | Bài theo chuyên mục | Breadcrumb, H1 + mô tả, lưới bài, phân trang | Đọc bài |
| `/tag/<tag>/` | Tag archive | Bài theo tag | Như category | Đọc bài |
| `/author/<user_nicename>/` | Author page | Tác giả hư cấu và bài của họ | Ảnh/bio, lưới bài, phân trang | Đọc bài |
| `/?s=<từ khóa>` | Search results (`search.php`) | Kết quả tìm kiếm | Form tìm kiếm, số kết quả, danh sách; trạng thái rỗng "No results" kèm gợi ý chuyên mục | Đổi từ khóa |
| (URL sai) | 404 (`404.php`) | Trang lỗi thiết kế riêng | Thông báo tiếng Anh, form tìm kiếm, 3 bài gợi ý | "Back to home" |
| `/destinations/` | Destinations archive (`archive-destination.php`) | Danh sách điểm đến | H1, lọc link theo region, lưới thẻ (ảnh, tên, region, best time) | Mở điểm đến |
| `/destinations/<slug>/` | Destination single (`single-destination.php`) | Chi tiết điểm đến | Breadcrumb, H1, ảnh, Trip Info (best time, cost/day USD, getting around), mô tả, bài liên quan | Đọc bài liên quan |
| `/region/<slug>/` | Region archive (`taxonomy-region.php`) | Điểm đến theo vùng | Như archive điểm đến | Mở điểm đến |
| `/about/` | About | Tạp chí và 2 tác giả | H1, sứ mệnh, 2 hồ sơ tác giả, link chuyên mục | "Contact us" |
| `/contact/` | Contact | Liên hệ | H1, form (name, email, message, honeypot, nonce) | "Send message" |
| `/about-this-project/` | About this project | Spec mục 1: mục tiêu, plugin dùng, phần tự code, thời gian làm | Mục tiêu, stack, phần tự code (7 mục), thời gian | — |
| `/privacy-policy/` | Privacy Policy | Trang chính sách (QC) | Nội dung ngắn, ghi rõ site demo | — |
| `/feed/`, `/wp-sitemap.xml`, `/robots.txt` | RSS, sitemap, robots | SEO | Do WP core cung cấp | — |

Menu chính: Home, Destinations, "Stories" (dropdown 5 chuyên mục), About, Contact. Menu footer: About this project, Privacy Policy, Contact.

## 3. Mô hình dữ liệu (CPT, taxonomy, meta, bảng tùy chỉnh, menu)

Tất cả đăng ký trong plugin `xdj-core` (đổi theme không mất dữ liệu).

- **CPT `destination`**: public, `has_archive` = `destinations`, rewrite slug `destinations`, supports `title, editor, thumbnail, excerpt`, `show_in_rest` = true, icon `dashicons-location-alt`.
- **Taxonomy `region`** (phân cấp, gắn vào `destination`): term "Northern Vietnam", "Central Vietnam", "Southern Vietnam", "Beyond Vietnam" (đề xuất; Travel Tips không phải vùng). `show_in_rest` = true, rewrite slug `region`.
- **Meta `destination`** (`register_post_meta`, `show_in_rest`, sanitize callback, meta box tự viết có nonce; không dùng ACF):

| Meta key | Kiểu | Ví dụ |
| --- | --- | --- |
| `xdj_best_time` | string | "October to April" |
| `xdj_cost_per_day` | integer (USD) | 45 |
| `xdj_getting_around` | string (textarea) | "Rent a scooter or take Grab; the old quarter is walkable." |

- **Liên kết bài và điểm đến**: post meta `xdj_destination_id` (integer, ID `destination`) đăng ký cho `post`, chọn bằng meta box dropdown ở bài (đề xuất). Trang điểm đến truy vấn bài có `xdj_destination_id` = ID hiện tại.
- Category: Northern Vietnam, Central Vietnam, Southern Vietnam, Beyond Vietnam, Travel Tips (bài chỉ gán vào 5 chuyên mục này, không dùng Uncategorized).
- Tag: bộ chung 10 tag (Food, Culture, Hiking, Beaches, Budget, Photography, Local Life, Itinerary, Transport, Nature), ≥ 2 tag/bài.
- Người dùng: 2 user vai trò `author`, hư cấu (mục 7). Bài công khai không do user quản trị đứng tên.
- Bảng tùy chỉnh: không. Option: `xdj_subscribers` (mảng email, đề xuất).
- Block pattern: `xdj/trip-info-box` (đăng ký trong `xdj-core`).
- Menu: vị trí `primary` (GeneratePress) và `footer` (đăng ký thêm trong child theme).
- Không cron, không REST route tự viết.

## 4. Theme và plugin

Đã xác minh ngày 2026-12-04 qua API wordpress.org.

| Slug wordpress.org | Vai trò | Lý do | Cài ở local? |
| --- | --- | --- | --- |
| `generatepress` (v3.6.1, cập nhật 2025-12-01, cần WP 6.5, PHP 7.4) | Theme cha | Theo spec; nhẹ, hợp mục tiêu PageSpeed ≥ 90 | Có (`WP theme install generatepress --activate` rồi kích hoạt child) |
| `xdj-child` (tự viết) | Child theme: template, CSS, hook hiển thị | Theo spec | Có (symlink từ repo, T01) |
| `xdj-core` (tự viết) | CPT, taxonomy, meta, block pattern, SEO meta/schema, form | Theo spec | Có (symlink từ repo, T01) |
| `antispam-bee` (v2.11.13, cập nhật 2026-08-23, tested 7.1.5, ~700k cài) | Chặn spam bình luận | Miễn phí, không cần tài khoản/API key (Akismet cần đăng ký) | Có |
| Không dùng plugin SEO (Rank Math/Yoast) | — | Tự code trong `xdj-core`: meta description (từ excerpt), JSON-LD `Article` + `BreadcrumbList`, Open Graph cơ bản; dùng WP core sitemap, canonical, robots.txt. Ít plugin, nhẹ hơn, thể hiện kỹ năng PHP. Ngoại lệ so với spec mục 2 (xem mục 8) | — |
| `wordfence` hoặc `solid-security` (miễn phí; Builder xác minh slug khi cài) | Bảo mật | QC yêu cầu "plugin bảo mật bật" | Không ở local; ghi "khi lên hosting" |
| `wp-super-cache` hoặc `litespeed-cache` | Cache | Spec mục 2 | Không ở local; "khi lên hosting" (tối ưu bằng code ở T13) |

Công cụ dev (không phải plugin WP): PHPCS + WPCS qua composer và PHP có sẵn của Local (T12); Lighthouse local qua `npx lighthouse` (cần Chrome; nếu không chạy được thì MANUAL).

Font: Fraunces (hoặc Lora) + một sans cho UI, tự host woff2 trong `xdj-child/assets/fonts/` (không gọi Google Fonts). Chốt theo `design.md`.

## 5. Task (mỗi task ≤ 2 giờ)

Phiên 90 phút: T01 → T02 → T03 → T04 cho ra site xem được. T05 trở đi để sau. Lệnh chạy từ `<project-root>`; `WP` = `bash scripts/wp.sh xe-dich-journal`; `SITE` = `http://localhost:8883`. Không có Git: cột commit ghi "không áp dụng"; Builder ghi tiến độ vào BUILD-LOG.md.

| Mã | Task | File tạo/sửa | Phụ thuộc | Xong khi… | Commit gợi ý | Trạng thái |
| --- | --- | --- | --- | --- | --- | --- |
| T01 | Scaffold + nối vào Local. Tiền đề: người dùng đã tạo site Local `xe-dich-journal` (PHP 8.2, nginx, MySQL 8.0) và `scripts/wp.sh` đã có. Tạo child theme rỗng và plugin rỗng trong repo, rồi symlink vào site Local: `ln -s "<project-root>/sites/xe-dich-journal/wp-content/themes/xdj-child" "$HOME/Local Sites/xe-dich-journal/app/public/wp-content/themes/xdj-child"` và tương tự cho `plugins/xdj-core` (nếu symlink bị nginx/Local từ chối, ghi vào BUILD-LOG và dừng, báo người dùng; không dùng cách khác). `seed/setup.sh` (idempotent, gọi `bash scripts/wp.sh xe-dich-journal …`): cài + kích hoạt GeneratePress, kích hoạt `xdj-child` và `xdj-core`, cài + kích hoạt `antispam-bee`, locale en_US, timezone `Asia/Ho_Chi_Minh`, permalink `/%postname%/`, tên site "Xê Dịch Journal" + tagline, tắt đăng ký người dùng, đặt "Hello world" và "Sample Page" sang draft (không xóa), xác nhận `DISALLOW_FILE_EDIT` và `WP_DEBUG` trong wp-config qua `WP config set` (đề xuất). `README.md` khung (cách tạo site Local, symlink, chạy setup/seed) | `wp-content/themes/xdj-child/style.css` (Template: generatepress, Text Domain: xdj), `functions.php` (enqueue qua `wp_enqueue_scripts`, `load_child_theme_textdomain`), `wp-content/plugins/xdj-core/xdj-core.php` (header, `ABSPATH` guard), `seed/setup.sh`, `README.md` | không | `WP core version` in số phiên bản; `WP theme list --status=active --field=name` = `xdj-child`; `WP plugin list --status=active --field=name` có `xdj-core` và `antispam-bee`; `WP option get permalink_structure` = `/%postname%/`; `ls -la "$HOME/Local Sites/xe-dich-journal/app/public/wp-content/themes/"` thấy `xdj-child ->` trỏ vào repo; `curl -sI http://localhost:8883/ \| head -1` chứa 200; `bash seed/setup.sh` chạy 2 lần không lỗi | không áp dụng | [x] |
| T02 | Plugin `xdj-core`: CPT `destination`, taxonomy `region`, meta (3 trường + `xdj_destination_id` cho post), meta box có nonce + sanitize + capability check; tạo 4 term region ở seed | `xdj-core/xdj-core.php`, `includes/post-types.php`, `includes/meta-boxes.php`; hàm/class prefix `xdj_`/`Xdj_` | T01 | `WP post-type list --field=name` có `destination`; `WP taxonomy list --field=name` có `region`; `WP post create --post_type=destination --post_title="Test" --post_status=draft --porcelain` trả ID, rồi `WP post meta update <id> xdj_best_time "Oct-Apr"` và `WP post meta get <id> xdj_best_time` trả "Oct-Apr" (bài test để nguyên ở draft, không xóa); `WP eval 'echo post_type_exists("destination")?"ok":"no";'` in `ok`; `wp-content/debug.log` (trong thư mục Local) không có warning | không áp dụng | [x] |
| T03 | Template chính và style nền (đọc `design.md`): header (logo chữ, menu, tìm kiếm), footer (dòng "Portfolio demo website – not a real business", menu footer), `front-page.php`, `single.php`, `single-destination.php`, `archive-destination.php`, `taxonomy-region.php`, `archive.php` (category/tag/author), `search.php`, `404.php`, `template-parts/card-post.php`, `card-destination.php`. CSS biến, cỡ chữ 18 px, nội dung ≈ 70ch, responsive 375/768/1280. Escape mọi output; chuỗi bọc `esc_html__( '…', 'xdj' )`; đăng ký menu `footer` | `xdj-child/` các file trên, `assets/css/main.css`, `assets/fonts/*.woff2`, `functions.php` | T01, T02 | Sau khi có 1 bài publish thử (`WP post create`): `curl -s $SITE/ \| grep -c "<h1"` = 1; `curl -so /dev/null -w "%{http_code}" $SITE/destinations/` = 200; `$SITE/khong-ton-tai/` trả 404 và chứa "Back to home"; `$SITE/?s=test` trả 200; trang chủ chứa đúng 1 lần "Portfolio demo website – not a real business"; `debug.log` không có PHP warning/notice | không áp dụng | [x] |
| T04 | Seed cơ bản chạy lại được: 2 tác giả, 5 category + mô tả, 10 tag, 4 region, 6 điểm đến (đủ 3 meta, ảnh đại diện, nội dung 150–250 từ), 6 bài đầy đủ (300–800 từ, ảnh đại diện, excerpt làm mô tả SEO, ≥ 2 tag, gán điểm đến và tác giả; mỗi chuyên mục ≥ 1 bài; 1 bài sticky), 4 trang (About, Contact, About this project, Privacy Policy), menu chính + footer, trang chủ tĩnh = Home. Nội dung trong `seed/content/` (Markdown/HTML + front-matter hoặc JSON), ảnh nén sẵn (≤ 1600 px, ≤ 250 KB) trong `seed/images/`, ghi nguồn ảnh vào README. Idempotent: kiểm tồn tại theo slug/meta `xdj_seed_key` trước khi tạo. Seed không xóa gì | `seed/seed.sh`, `seed/content/*`, `seed/images/*`, `README.md` (Image credits) | T01, T02, T03 | `bash seed/seed.sh` chạy 2 lần; `WP post list --post_type=post --post_status=publish --format=count` = 6; `WP post list --post_type=destination --post_status=publish --format=count` = 6; `WP user list --role=author --format=count` = 2; `curl -s $SITE/ \| grep -c 'class="xdj-card'` ≥ 6 (hoặc ảnh chụp Playwright); `grep -ril "lorem ipsum" seed/ wp-content/` không có kết quả; `WP eval` xác nhận không bài nào có tác giả là quản trị | không áp dụng | [x] |
| T05 | Hoàn tất 12 bài: thêm 6 bài còn lại (phân bổ mục 7), tag, điểm đến liên kết, ảnh | `seed/content/*`, `seed/images/*`, `seed/seed.sh` | T04 | `WP post list --post_type=post --post_status=publish --format=count` = 12; mỗi category ≥ 2 bài (`WP term list category --fields=name,count`); `WP eval` in 0 bài thiếu ảnh đại diện, 0 bài < 2 tag, 0 bài ngoài 300–800 từ; mỗi điểm đến ≥ 1 bài liên kết | không áp dụng | [x] |
| T06 | SEO tự code trong `xdj-core`: meta description (excerpt hoặc cắt 155 ký tự), `title-tag`, Open Graph/canonical cơ bản, JSON-LD `Article` (post) và `BreadcrumbList` (post, category, destination), `noindex` cho search; kiểm RSS và `/wp-sitemap.xml` có CPT `destination` | `xdj-core/includes/seo.php` | T04 | `curl -s $SITE/<post-slug>/ \| grep -c 'application/ld+json'` ≥ 2; JSON-LD parse được (Playwright `JSON.parse`) và đúng `@type`; mọi trang đã seed có đúng 1 `meta name="description"`; `curl -sI $SITE/feed/` content-type chứa `xml`; `$SITE/wp-sitemap.xml` 200 và có `wp-sitemap-posts-destination-1.xml`; `$SITE/robots.txt` 200 | không áp dụng | [x] |
| T07 | Thời gian đọc (200 từ/phút) và mục lục tự động từ H2/H3 (filter `the_content` thêm `id`; chỉ hiện khi ≥ 3 heading; `nav` có `aria-label`, điều hướng bàn phím) | `xdj-child/inc/reading-time.php`, `inc/toc.php`, CSS | T05 | Mọi bài có "min read" (`curl \| grep -c "min read"` ≥ 1); bài dài có `nav.xdj-toc` với số link = số H2/H3; bài ngắn không có | không áp dụng | [x] |
| T08 | Bài liên quan cùng chuyên mục cuối bài (WP_Query, loại bài hiện tại, 3 bài), bài liên quan trên trang điểm đến, điểm đến liên quan cuối bài | `xdj-child/inc/related.php`, `template-parts/related-posts.php`, `single.php`, `single-destination.php` | T05 | Playwright đếm `.xdj-related .xdj-card` ≥ 1 trên bài có chuyên mục ≥ 2 bài, không chứa chính nó; mỗi trang điểm đến ≥ 1 bài liên quan | không áp dụng | [x] |
| T09 | Breadcrumb hiển thị (`aria-label`, khớp BreadcrumbList), nút chia sẻ viết tay (Facebook share URL, "Copy link" bằng `navigator.clipboard` + thông báo `aria-live`, JS nhỏ `defer`), block pattern `xdj/trip-info-box` | `xdj-child/inc/breadcrumbs.php`, `inc/share.php`, `assets/js/share.js`, `xdj-core/includes/patterns.php` | T05, T06 | Bài/chuyên mục/điểm đến có `nav.xdj-breadcrumb`; Copy link ghi đúng URL vào clipboard (Playwright); `WP eval 'echo WP_Block_Patterns_Registry::get_instance()->is_registered("xdj/trip-info-box")?"ok":"no";'` in `ok`; pattern được chèn vào 1 bài seed | không áp dụng | [x] |
| T10 | Bình luận: bật trên bài, kiểm duyệt (`comment_moderation` = 1, `comment_previously_approved` = 1), cấu hình Antispam Bee qua `WP option update` (không dịch vụ ngoài), tùy biến form bình luận (nhãn tiếng Anh, a11y) | `seed/setup.sh`, filter trong `xdj-child/functions.php` hoặc `comments.php`, CSS | T03 | `WP option get comment_moderation` = 1; Playwright gửi bình luận thì `WP comment list --status=hold --format=count` tăng 1 và hiện "Your comment is awaiting moderation"; `WP plugin is-active antispam-bee` thành công; email thông báo bình bình luận xuất hiện trong Mailpit của Local (không ra ngoài) | không áp dụng | Bỏ – CR-01 (người dùng yêu cầu bỏ bình luận; xem CR-01.4) |
| T11 | Form liên hệ và đăng ký nhận tin viết tay trong `xdj-core` (admin-post, nonce, honeypot, sanitize + validate, thông báo tiếng Anh, `wp_mail` tới admin, email đăng ký lưu option `xdj_subscribers` không trùng) — đề xuất | `xdj-core/includes/forms.php`, `xdj-child/template-parts/newsletter.php`, trang Contact | T04 | Gửi hợp lệ (Playwright) hiện "Thank you"; email sai hiện lỗi tiếng Anh; gửi lại cùng email thì `WP option get xdj_subscribers --format=json` không trùng; honeypot bị điền thì từ chối; email liên hệ xuất hiện trong Mailpit | không áp dụng | Gộp vào CR-01.1/CR-01.2 (đã làm; lưu bằng CPT `xdj_inquiry` loại newsletter thay cho option `xdj_subscribers`) |
| T12 | PHPCS + WPCS bằng composer và PHP của Local (không Docker). Tạo `composer.json` (require-dev `wp-coding-standards/wpcs` ^3, `dealerdirect/phpcodesniffer-composer-installer`, `phpcompatibility/phpcompatibility-wp`) và `phpcs.xml.dist` (rule `WordPress`, text domain `xdj`, prefix `xdj`, quét `wp-content/themes/xdj-child` + `wp-content/plugins/xdj-core`, loại `vendor`). Tìm PHP của Local: `ls "$HOME/Library/Application Support/Local/lightning-services/"` (thư mục `php-8.2.*`, binary `bin/darwin*/bin/php`), gọi `PHP`. Cài: `"$PHP" /Applications/Local.app/Contents/Resources/extraResources/bin/composer install` (từ thư mục `sites/xe-dich-journal`; nếu `composer` là script bọc sẵn PHP thì chạy trực tiếp). Chạy: `"$PHP" vendor/bin/phpcs`; tự sửa: `"$PHP" vendor/bin/phpcbf`. Sửa mọi lỗi và cảnh báo | `composer.json`, `phpcs.xml.dist`, sửa code theo báo cáo | T02–T11 | `"$PHP" vendor/bin/phpcs` thoát mã 0, không in lỗi/cảnh báo trên `xdj-child` và `xdj-core` | không áp dụng | [x] |
| T13 | Tối ưu hiệu năng và a11y: preload font chính, `font-display: swap`, ảnh có `width`/`height`, `loading="lazy"` (trừ ảnh LCP), `fetchpriority="high"` ảnh đầu bài, gỡ script/style thừa, `srcset`; tương phản AA, skip link, focus rõ. Chạy Lighthouse local | `xdj-child/functions.php`, CSS, template | T03–T11 | `npx lighthouse $SITE/<post-slug>/ --form-factor=mobile --only-categories=performance,accessibility,seo,best-practices --output=json --output-path=<scratchpad>/lh.json --chrome-flags="--headless"`: Performance ≥ 90 (bài), Accessibility/SEO/Best Practices ≥ 90; LCP < 2,5 s; CLS < 0,1 (ghi số vào BUILD-LOG.md). Lưu ý Local có thể dùng chứng chỉ tự ký nếu bật SSL; dùng http | không áp dụng | [x] |
| T14 | Hoàn thiện tài liệu và kiểm tra chéo: README đầy đủ (tạo site Local, symlink, setup/seed, ảnh credits, phần tự code), nội dung trang "About this project", kiểm đổi theme (S3-AC2), bảo mật cơ bản (`DISALLOW_FILE_EDIT`, user không phải `admin`), favicon (SVG tự vẽ hoặc `site_icon`), chạy `node scripts/check-handoff.mjs xe-dich-journal` | `README.md`, `seed/*`, `handoff/BUILD-LOG.md` | T01–T13 | Làm theo README trên site Local mới ra đúng site; `WP theme activate twentytwentyfive` rồi `WP post list --post_type=destination --format=count` vẫn = 6 và admin `edit.php?post_type=destination` truy cập được; kích hoạt lại `xdj-child`; `check-handoff` không báo lỗi | không áp dụng | [x] |

Ràng buộc an toàn cho Builder: không `wp post delete`, không xóa site Local, không `rm`; tạo file nhiều dòng bằng Write, không heredoc. Mu-plugin `no-outbound-mail.php` (nếu có trong site) không được gỡ hay sửa; email Local bị bắt vào Mailpit là kết quả mong đợi.

## 6. Tiêu chí nghiệm thu

Tiêu chí riêng Site 3 (nguyên văn spec mục 5):

| Mã | Tiêu chí (nguyên văn spec) | Cách kiểm | Task |
| --- | --- | --- | --- |
| S3-AC1 | PageSpeed mobile trang bài viết ≥ 90. | Lighthouse local (mobile) trên 1 bài dài; PageSpeed Insights thật = MANUAL | T07, T13 |
| S3-AC2 | Đổi sang theme khác thì dữ liệu điểm đến vẫn còn trong admin. | wp-cli: `WP theme activate twentytwentyfive`, `WP post list --post_type=destination --format=count` = 6, `edit.php?post_type=destination` 200 (Playwright đăng nhập); kích hoạt lại `xdj-child` | T02, T14 |
| S3-AC3 (thay bởi S3-AC3-CR01) | ~~Bình luận hoạt động, có kiểm duyệt và chặn spam (Akismet hoặc Antispam Bee).~~ Lệch spec có chủ đích: người dùng yêu cầu bỏ bình luận (nguồn: handoff/CHANGE-REQUEST-01.md). | Playwright gửi bình luận → hold; wp-cli `comment_moderation`=1, `plugin is-active antispam-bee`; gửi mẫu spam/honeypot bị chặn; Mailpit | T10 |
| S3-AC3-CR01 | Bình luận tắt hoàn toàn (thay S3-AC3, nguồn: CR-01 – lệch spec có chủ đích theo yêu cầu người dùng). Form liên hệ / nhận tin / báo giá có chặn spam (honeypot, bẫy thời gian, giới hạn tần suất). | `curl -s $SITE/three-days-in-hanoi/ \| grep -ciE 'leave a (comment\|reply)\|id="respond"\|comment-form'` = 0; `WP option get default_comment_status` = closed; Playwright `qa/tests/xe-dich-journal-cr01.spec.ts` (honeypot/bẫy thời gian không tạo bản ghi) | CR-01.4, CR-01.1 |
| S3-AC4 | RSS feed, sitemap XML và schema `Article` / `BreadcrumbList` hợp lệ. | `curl` `/feed/` (parse XML), `/wp-sitemap.xml`; JSON-LD parse + đúng `@type` (Playwright); Rich Results Test thật = MANUAL | T06 |
| S3-AC5 | PHPCS không báo lỗi trên `xdj-child` và `xdj-core`. | PHPCS (lệnh ở T12) | T12 |

QC checklist chung (nguyên văn spec mục 8):

| Mã | Tiêu chí (nguyên văn spec) | Cách kiểm | Task |
| --- | --- | --- | --- |
| C-1 | Responsive ở 375 px, 768 px, 1280 px, 1920 px; không tràn ngang, chữ không dưới 16 px trên mobile | Playwright 4 viewport, `scrollWidth <= innerWidth`, `font-size` computed ≥ 16 px | T03, T13 |
| C-2 | Chạy đúng trên Chrome, Safari (iOS), Firefox | Playwright chromium/firefox/webkit; Safari iOS thật = MANUAL | T03, T13 |
| C-3 | PageSpeed đạt mức của site; LCP < 2,5 s, CLS < 0,1 | Lighthouse local; PageSpeed thật = MANUAL | T13 |
| C-4 | Accessibility: alt cho ảnh, độ tương phản đạt WCAG AA, điều hướng được bằng bàn phím, form có label | Lighthouse a11y, axe (Playwright); Tab thủ công = MANUAL | T03, T10, T11, T13 |
| C-5 | SEO: title và meta description mọi trang, 1 thẻ H1/trang, sitemap XML, robots.txt, permalink dạng tên bài | Playwright duyệt mọi URL (h1, title, meta description); `curl` sitemap/robots; `WP option get permalink_structure` | T01, T03, T06 |
| C-6 | Mọi form gửi được, có thông báo thành công/lỗi đúng ngôn ngữ của site, có chặn spam | Playwright (liên hệ, nhận tin, báo giá – bình luận đã bỏ theo CR-01); email local trong `runtime/mail/xe-dich-journal/` | T11 (gộp vào CR-01.1, CR-01.2), CR-01.6 |
| C-7 | 0 link chết, 0 lỗi console JS, 0 notice/warning PHP với WP\_DEBUG bật | Playwright crawl link nội bộ + bắt console; `grep` `debug.log` | T03, T13, T14 |
| C-8 | Không còn Lorem ipsum, ảnh placeholder, hoặc chuỗi sai ngôn ngữ | `grep -ri "lorem ipsum"`; Playwright quét chuỗi tiếng Việt trên trang công khai (tên "Xê Dịch" là ngoại lệ) | T04, T05, T14 |
| C-9 | Bảo mật cơ bản: không dùng user `admin`, mật khẩu mạnh, plugin bảo mật bật, `DISALLOW_FILE_EDIT` | `WP user list`; `WP config get DISALLOW_FILE_EDIT`; plugin bảo mật = "khi lên hosting" (ghi RELEASE.md); mật khẩu admin do người dùng đặt trong Local = MANUAL | T14 |
| C-10 | Favicon, trang 404, trang Chính sách bảo mật, dòng "Website demo" ở footer | Playwright: `link[rel~=icon]`, 404 thiết kế riêng, `/privacy-policy/` 200, footer có "Portfolio demo website – not a real business" | T03, T04, T14 |
| C-11 | Cài lại từ đầu theo README trên máy sạch thành công | Làm lại README trên site Local mới; máy khác = MANUAL | T14 |

## 7. Nội dung mẫu cần tạo

Ngôn ngữ en_US, giọng tạp chí tối giản cho khách quốc tế. Giá USD. Ảnh Unsplash/Pexels (ghi nguồn trong README), không người thật nổi tiếng.

**Tác giả (user hư cấu, vai trò author):**
- `mai.tran` (Mai Tran): miền Bắc, miền Trung, đồ ăn.
- `daniel.ward` (Daniel Ward): miền Nam, Beyond Vietnam, Travel Tips.
- Email `@example.com`; bio 40–60 từ; ảnh đại diện SVG trừu tượng.

**12 bài** (300–800 từ, ảnh đại diện, excerpt làm mô tả SEO, ≥ 2 tag). Phân bổ Northern 3, Central 3, Southern 2, Beyond 2, Travel Tips 2 (mục 8):
1. Three Days in Hanoi: Streets, Coffee and Quiet Corners (Northern; Food, Itinerary; điểm đến Hanoi) [T04]
2. Trekking Sapa Without the Crowds (Northern; Hiking, Local Life; Sapa) [T04]
3. A Slow Boat Through Ha Long Bay's Quieter Side (Northern; Nature, Photography; Hanoi) [T05]
4. Hoi An After the Lanterns Go Out (Central; Culture, Photography; Hoi An) [T04]
5. Riding the Hai Van Pass from Hue to Da Nang (Central; Transport, Nature; Da Nang) [T05]
6. Eating Your Way Through Da Nang for Under $15 a Day (Central; Food, Budget; Da Nang) [T05]
7. The Mekong Delta by Boat and Bicycle (Southern; Local Life, Nature; Mekong Delta) [T04]
8. Saigon in 48 Hours: A First-Timer's Route (Southern; Itinerary, Food; Ho Chi Minh City) [T05]
9. Luang Prabang, a Gentle Detour from Vietnam (Beyond; Culture, Local Life) [T04]
10. Crossing into Cambodia: Siem Reap by Land (Beyond; Transport, Budget) [T05]
11. How to Get a Vietnam e-Visa Without the Stress (Travel Tips; Budget, Transport) [T04]
12. Packing for Vietnam's Three Climates (Travel Tips; Itinerary, Nature) [T05]

**6 điểm đến (CPT, đủ 3 meta, ảnh):**

| Điểm đến | Region | Best time | Cost/day (USD) | Getting around |
| --- | --- | --- | --- | --- |
| Hanoi | Northern Vietnam | October to April | 45 | Walk the Old Quarter, Grab for longer hops |
| Sapa | Northern Vietnam | March to May, September to November | 40 | Sleeper bus or train from Hanoi, then scooter or on foot |
| Hoi An | Central Vietnam | February to May | 50 | Bicycle and on foot; Da Nang airport 45 min away |
| Da Nang | Central Vietnam | March to August | 48 | Grab, airport inside the city |
| Mekong Delta | Southern Vietnam | December to April | 38 | Boats, bicycles, local buses from Ho Chi Minh City |
| Ho Chi Minh City | Southern Vietnam | December to April | 55 | Grab, metro line 1, walking in District 1 |

Bài Beyond Vietnam để trống `xdj_destination_id`.

**Trang:** About, Contact, About this project, Privacy Policy (150–400 từ, nội dung thật).
**Bình luận mẫu (đề xuất):** 2 bình luận đã duyệt trên bài 1, tên hư cấu, `@example.com`.
**Tag (10):** Food, Culture, Hiking, Beaches, Budget, Photography, Local Life, Itinerary, Transport, Nature.

## 8. Mâu thuẫn / thiếu trong spec, giả định, câu hỏi cho người dùng

1. SEO plugin: spec mục 2 nói chọn Rank Math/Yoast dùng chung cả bộ, nhưng Site 3 là code tay. Giả định: không dùng plugin SEO, tự code meta/JSON-LD, dùng sitemap/robots/canonical của core. (cần người dùng chốt, không chặn T01)
2. 12 bài / 5 chuyên mục không chia hết: đề xuất 3/3/2/2/2.
3. Region "Beyond Vietnam" không có điểm đến trong 6 điểm: giữ 6 điểm đến, ẩn region rỗng ở trang chủ. (cần người dùng chốt)
4. Đăng ký nhận tin và form Liên hệ: spec không nêu cơ chế; đề xuất form tự viết (nonce, honeypot), email vào Mailpit của Local. Bản tĩnh không chạy form.
5. Trang "About this project" (spec mục 1) không nằm trong sitemap Site 3: thêm dưới slug `about-this-project`.
6. User quản trị Local: Local tạo user admin do người dùng đặt khi tạo site; QC C-9 yêu cầu không dùng tên `admin`. Đề xuất người dùng đặt tên khác khi tạo site Local; bài công khai chỉ do 2 tác giả hư cấu đứng tên. Mật khẩu mạnh = MANUAL. (cần người dùng chốt)
7. Plugin bảo mật và cache chỉ "khi lên hosting"; ghi RELEASE.md.
8. Lighthouse local chỉ gần đúng PageSpeed thật; điểm thật = MANUAL. Không có Chrome headless thì phần đo của T13 ghi MANUAL.
9. Ảnh Unsplash/Pexels cần mạng khi tải lần đầu; giữ ảnh nén trong `seed/images/` để cài lại offline; ghi tác giả ảnh trong README.
10. `design.md` chưa có; T03 phụ thuộc vào nó, T01–T02 không.
11. Thay đổi môi trường: không Docker/wp-env/Git. `.wp-env.json` bị bỏ qua. Cột commit và quy ước branch `site/<slug>` trong CLAUDE.md không áp dụng cho site này. Symlink theme/plugin phụ thuộc Local/nginx cho phép; nếu không được thì báo người dùng (có thể phải copy tay, cần người dùng chốt). Đường dẫn PHP của Local trong T12 do Builder tự tìm.

GATE: PASS
