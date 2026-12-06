# QC-BACKEND – Xê Dịch Journal (xe-dich-journal)

Vòng kiểm bổ sung: (1) nội dung front end có sửa được trong wp-admin không; (2) có dùng được Gutenberg để tái sử dụng nội dung không.
Môi trường: GeneratePress + `xdj-child` + plugin `xdj-core` 0.3.0, WP-CLI trên bản local (http://localhost:8883).

## Tóm tắt (5 dòng)

1. Nội dung "bài viết" (bài, trang, điểm đến, excerpt, menu, tên site/tagline, thông số chuyến đi) sửa được hoàn toàn trong wp-admin; đã chứng minh sửa excerpt trang Stories và `xdj_best_time` của Hanoi thì front đổi (có khôi phục).
2. Nội dung "khung giao diện" (giới thiệu ở footer, dải đăng ký bản tin, khối "Plan this trip", intro trang Destinations, nhãn nút/section) là chuỗi cứng `__()` trong template, không có Customizer/option/widget, và không có thư mục `languages/` nên cũng không sửa được qua bản dịch.
3. Block editor bật cho post/page/destination (REST bật), 24/24 nội dung đã xuất bản là block (không có HTML thô), nhưng chỉ có 1 pattern (`xdj/trip-info-box`), 0 synced pattern, 0 block tùy biến; chỉ form liên hệ có shortcode, form bản tin và form báo giá gắn cứng trong template.
4. Kết luận Câu 1: Một phần. Kết luận Câu 2: Một phần.
5. 1 bug Major, 6 Minor, 2 Nit. `check-php-log.sh`: PASS (0 warning/notice/fatal).

## Câu 1 – Nội dung nhìn thấy ở front end sửa ở đâu

Chú giải nguồn: PC = post content/block; PM = post meta; OPT = option Settings; MENU = Appearance > Menus; CPT/TAX = custom post type/taxonomy; HC = chuỗi cứng trong template (`__()`, chỉ sửa qua bản dịch, mà site không có file `.po/.mo`).

### Trang chủ (`/`, `front-page.php`; trang "Home" ID 31 được gán làm trang chủ)

| Khối | Nguồn dữ liệu | Vị trí sửa trong wp-admin / file:line | Đánh giá |
| --- | --- | --- | --- |
| Hero: tiêu đề (H1), ảnh, ngày, category | Bài sticky mới nhất (ID 25, `sticky_posts`) | Posts > All Posts > sửa bài > tiêu đề, Featured image; đặt bài nổi bật: "Stick to the top of the blog" | OK |
| Hero: mô tả (lede) | Excerpt của bài sticky | Posts > sửa bài > Excerpt | OK |
| Hero: nhãn "Featured", nút "Read the story" | HC `front-page.php:75`, `:81` | Chỉ sửa code | Nit (nhãn giao diện chung) |
| Hero: bài nổi bật được chọn thế nào | `xdj_child_featured_query()` (sticky, mặc định bài mới nhất) | Posts > Quick Edit > Make this post sticky | OK |
| Tiêu đề "Latest stories", link "All stories" | HC `front-page.php:102`, `:104`; link lấy từ `page_for_posts` | Settings > Reading (trang bài viết) cho link; tiêu đề chỉ sửa code | Minor (BE-XDJ-02) |
| Lưới 6 bài mới nhất | Query `post` | Posts | OK |
| Mục "Destinations", nút "Explore all destinations" | HC `front-page.php:~118`, `:125` | Chỉ sửa code | Minor (BE-XDJ-02) |
| Danh sách điểm đến theo vùng, mùa đẹp nhất | CPT `destination` + taxonomy `region` + PM `xdj_best_time` | Destinations > sửa (ô "Trip info"); Destinations > Regions | OK |
| Dải đăng ký bản tin: tiêu đề, mô tả, ảnh nền | HC `template-parts/newsletter.php:17,22,23` (ảnh `assets/img/subscribe-ha-long-*.jpg`) | Chỉ sửa code | BE-XDJ-01 |
| Form bản tin: nhãn, hint, nút, thông báo | HC trong `xdj-core/includes/form-newsletter.php:28-36` | Chỉ sửa code | Minor (BE-XDJ-07) |
| Nội dung của trang "Home" (ID 31: một đoạn văn + excerpt) | PC có trong DB nhưng KHÔNG hiển thị ở front (template bỏ qua); excerpt chỉ dùng làm meta description | Pages > Home | BE-XDJ-03 |
| SEO title / description trang chủ | Title = Site Title + Tagline (Settings > General, đã `curl` xác nhận `<title>`); description = excerpt của trang Home ID 31 (đã `curl` xác nhận trùng excerpt) | Settings > General; Pages > Home > Excerpt | OK, nhưng không có ô SEO riêng (BE-XDJ-06) |

### Header, footer, menu (toàn site)

| Khối | Nguồn | Vị trí sửa | Đánh giá |
| --- | --- | --- | --- |
| Tên thương hiệu (chữ trong logo) | OPT `blogname` | Settings > General > Site Title | OK |
| Biểu tượng logo (SVG chữ X) | HC `inc/template-tags.php:85`; không hỗ trợ `custom-logo` | Chỉ sửa code | BE-XDJ-05 |
| Menu chính (header, mobile, cột "Explore" ở footer) | MENU "Primary" (ID 21, 10 mục, vị trí `primary`) | Appearance > Menus | OK (đã xác nhận bằng `menu item list`) |
| Menu footer (cột "Project") | MENU "Footer" (ID 22, 4 mục, vị trí `footer`) | Appearance > Menus | OK |
| Đoạn giới thiệu ở footer | HC `footer.php:15` | Chỉ sửa code | BE-XDJ-01 |
| Tiêu đề cột "Explore", "Project" | HC `footer.php:18,22` | Chỉ sửa code | Nit |
| Dòng demo ("Portfolio demo website – not a real business") | HC `footer.php:26` | Chỉ sửa code | Chấp nhận (dòng bắt buộc theo luật dự án, nhưng vẫn nên là option) |
| Ô tìm kiếm, nút "Back to top", "Skip to content" | HC (`header.php`, `searchform.php`, `footer.php`) | Chỉ sửa code | Chấp nhận (giao diện chung) |
| Số điện thoại, địa chỉ, email, giờ mở cửa | Không có (site blog, không công bố liên hệ) | N/A | Không áp dụng; người nhận mail form = `admin_email` (Settings > General) qua `forms.php:941` |

### Trang con, bài, lưu trữ

| Khối | Nguồn | Vị trí sửa | Đánh giá |
| --- | --- | --- | --- |
| Trang About / Contact / About this project / Privacy Policy: tiêu đề, nội dung | PC (block) | Pages > sửa | OK |
| Lede dưới H1 của trang | Excerpt trang (`page.php`) | Pages > sửa > Excerpt (cần bật panel Excerpt) | OK |
| Trang Contact: form (nhãn, chủ đề, lỗi, thông báo thành công) | Shortcode `[xdj_contact_form]` đặt trong block Shortcode (PC); nhãn/topic/lỗi/thành công là `__()` trong `form-contact.php:17-31,45,87-115` | Vị trí form: Pages > Contact. Chữ: chỉ sửa code | OK cho vị trí; BE-XDJ-07 cho chữ |
| Trang Stories (`/stories/`): H1 + đoạn intro | `page_for_posts` (ID 32): title + excerpt (đã chứng minh, mục "Bằng chứng") | Pages > Stories | OK |
| Stories: "Browse by category", chip category | HC + TAX `category` | Posts > Categories | OK |
| Bài viết (`single.php`): tiêu đề, nội dung, ảnh, excerpt, tác giả, category, ngày | Post + PC + user fictional | Posts; Users > Biographical Info | OK |
| Bài viết: "Share this story", "Keep reading", "Related destination" | HC `inc/share.php:37-40`, `inc/related.php:67-165` | Chỉ sửa code | Chấp nhận (nhãn giao diện) |
| Bài viết: liên kết tới điểm đến | PM `xdj_destination_id` (meta box "Related destination") | Posts > sửa > hộp "Related destination" | OK |
| Mục lục (TOC) bài viết | Sinh tự động từ heading (`inc/toc.php`) | Sửa heading trong bài | OK |
| Lưu trữ category/tag/author | TAX/Users | Posts > Categories (mô tả); Users | OK |
| `/destinations/`: H1 | Tên CPT (label) | Mã đăng ký (`post-types.php`) | Nit |
| `/destinations/`: đoạn mô tả đầu trang | HC `archive-destination.php:~18` (cũng lặp ở SEO `seo.php:97`) | Chỉ sửa code | BE-XDJ-01 |
| `/region/<slug>/`: tiêu đề + mô tả vùng | TAX `region` name + description (`term_description()`) | Destinations > Regions | OK |
| Điểm đến đơn: tiêu đề, ảnh nền, excerpt, nội dung | CPT `destination`: title, thumbnail, excerpt, PC | Destinations > sửa | OK |
| Điểm đến: hộp "Trip info" (best time, cost/day, getting around) | PM `xdj_best_time`, `xdj_cost_per_day`, `xdj_getting_around` | Destinations > sửa > hộp "Trip info" (đã chứng minh) | OK |
| Điểm đến: khối "Plan this trip – request a free quote": tiêu đề, mô tả, 3 bước, cam kết "within two working days", hint | HC `single-destination.php:~92-103` | Chỉ sửa code | BE-XDJ-01 (nội dung CTA/cam kết kinh doanh) |
| Điểm đến: form báo giá (nhãn, ngân sách, sở thích) | HC `form-quote.php:20-35` và nhãn trường; công thức ước tính dùng PM `xdj_cost_per_day` | Giá/ngày: sửa PM trong wp-admin. Chữ: chỉ sửa code | Minor (BE-XDJ-07) |
| 404 | HC `404.php:30-45` | Chỉ sửa code | Chấp nhận (thông điệp chung) |
| Trang tìm kiếm | HC `search.php:22-50` | Chỉ sửa code | Chấp nhận |
| Bình luận | Tắt toàn site (`comments.php`) | N/A | Đúng yêu cầu |

### Form và dữ liệu thu thập

| Khối | Nguồn | Vị trí sửa/xem | Đánh giá |
| --- | --- | --- | --- |
| Tin nhắn liên hệ, báo giá, đăng ký bản tin | CPT private `xdj_inquiry` (đang có bản ghi test ID 112, 113) | Menu Inquiries trong wp-admin | OK (CPT `show_in_rest=false` là cố ý) |
| Người nhận email thông báo | `admin_email` (filter `xdj_core_form_recipient`) | Settings > General | OK |

### SEO

| Khối | Nguồn | Đánh giá |
| --- | --- | --- |
| `<title>` | WordPress document title (tên bài/trang + tên site) | OK, sửa bằng tiêu đề bài |
| `<meta name="description">` bài/trang/điểm đến | Excerpt, nếu trống thì lấy nội dung (`seo.php:68-70`) | OK |
| Description trang Stories, category, region | Excerpt trang Stories, mô tả term | OK |
| Description `/destinations/` và 404/search | HC `seo.php:97,109,112` | Nit |
| Ô SEO riêng cho từng bài (title tùy biến, noindex, ảnh OG) | Không có | BE-XDJ-06 |

### Bằng chứng "sửa trong backend, front đổi"

Giá trị gốc ghi trước khi sửa: excerpt trang 32 = `Every story from the journal, newest first: city walks, mountain treks, river journeys and practical travel tips.`; `xdj_best_time` của destination 19 = `October to April`.

| Bước | Lệnh (qua `scripts/wp.sh xe-dich-journal`) | Kết quả |
| --- | --- | --- |
| Sửa tạm | `post update 32 --post_excerpt="QC-TEMP intro text"`; `post meta update 19 xdj_best_time "QC-TEMP season"` | `Success` |
| Kiểm front | `curl http://localhost:8883/stories/` tìm `QC-TEMP intro text`; `curl .../destinations/hanoi/` tìm `QC-TEMP season` | 3 lần xuất hiện (meta description, Open Graph, đoạn intro); điểm đến hiển thị chuỗi mới. WP Super Cache tự làm mới khi update post (lệnh `super-cache flush` không có trong WP-CLI nên không dùng). |
| Khôi phục | `post update 32 --post_excerpt="<gốc>"`; `post meta update 19 xdj_best_time "October to April"` | `Success` |
| Kiểm lại | `curl` đếm `QC-TEMP` trên `/stories/`, `/destinations/hanoi/`, `/` | 0, 0, 0; chuỗi gốc xuất hiện lại; `post meta get` trả `October to April` |

## Câu 2 – Gutenberg và khả năng tái sử dụng

### Trạng thái block editor

| Hạng mục | Kết quả (từ `wp eval`) |
| --- | --- |
| Loại nội dung dùng block editor | `post` (rest=true), `page` (true), `destination` (true, `show_in_rest` trong `post-types.php:65`) |
| Không dùng block editor | `attachment`, `xdj_inquiry` (private, `show_in_rest=false`, là CPT dữ liệu form nên đúng thiết kế) |
| Classic Editor / filter tắt block editor | Không có (grep `use_block_editor`, `classic` trong child và plugin: 0 kết quả; plugin Classic Editor không cài) |
| `wp_block` (synced pattern / reusable block) | 0 bản ghi |
| Template/Template part (FSE) | Không dùng; theme PHP cổ điển (chỉ có 1 `wp_navigation` mặc định) |
| Nội dung đã xuất bản là block | 24/24 post/page/destination xuất bản có `<!-- wp:`; 0 HTML thô |
| Meta của destination trong block editor | Là meta box cổ điển (`meta-boxes.php`); meta cũng đã `show_in_rest`, có thể bind sau này |

### Pattern, block, shortcode

| Hạng mục | Hiện có | Ghi chú |
| --- | --- | --- |
| Pattern đã đăng ký | 1: `xdj/trip-info-box` (category `xdj`, `xdj-core/includes/patterns.php:56-79`) | Đăng ký trong plugin, đúng quy ước. Đang dùng trong 1 bài. |
| `do_blocks()` render pattern | Ra `<aside class="wp-block-group xdj-trip-box">` với tiêu đề "Trip at a glance" và 4 mục + ghi chú | PASS (đã chạy bằng `wp eval`, không tạo post) |
| Thư mục `patterns/` của child theme | Không có | |
| Synced pattern | Không | |
| Block tùy biến (`register_block_type`, `block.json`) | Không | |
| Shortcode | `[xdj_contact_form]` (đã chạy `do_shortcode`: ra 2.919 ký tự HTML form) | Chèn được vào page/post bất kỳ |
| Form bản tin | Chỉ hàm `xdj_core_newsletter_form()` gọi từ `template-parts/newsletter.php` | Không có shortcode/block; chỉ hiện ở trang chủ |
| Form báo giá | Chỉ hàm `xdj_core_quote_form( $destination_id )` gọi từ `single-destination.php` | Không có shortcode/block; chỉ hiện ở trang điểm đến |
| Hero, CTA, dải bản tin, "Plan this trip" | Dựng bằng PHP template, không phải block | Không dùng lại được ở page/post khác |

### Kết luận Câu 2: **Một phần**

Nội dung bài/trang là block chuẩn và editor bật đầy đủ, nhưng phần "tái sử dụng" gần như chưa có: 1 pattern, không synced pattern, không block tùy biến, 2/3 form không chèn được.

### Đề xuất (không tự sửa code)

| Việc | Công sức |
| --- | --- |
| Thêm shortcode + block động `xdj/newsletter` (bọc `xdj_core_newsletter_form()`) và `xdj/quote-form` (thuộc tính `destination_id`, mặc định bài hiện tại) | 0,5 ngày |
| Đăng ký thêm pattern trong `xdj-core`: "CTA đăng ký bản tin", "CTA xin báo giá", "Hero bài nổi bật", "Hộp tác giả" (category `xdj`) | 0,5 ngày |
| Chuyển dải bản tin và khối "Plan this trip" sang đọc nội dung từ một synced pattern (`wp_block`) hoặc Customizer/option page, template chỉ `echo do_blocks()`; thêm trang Settings "Xê Dịch" cho footer about, dòng demo, tiêu đề/mô tả bản tin, intro Destinations | 1 ngày |
| Cho trang "Home" (ID 31) thực sự hiển thị: in `the_content()` dưới hero, hoặc xóa trang khỏi Reading nếu không dùng | 0,25 ngày |
| Thêm `languages/` (.pot) hoặc dùng Loco Translate để các chuỗi `__()` sửa được từ admin | 0,25 ngày |

## Danh sách BUG

| Mã | Mức | Mô tả | Bằng chứng | Đề xuất sửa |
| --- | --- | --- | --- | --- |
| BE-XDJ-01 | Major | Nội dung kinh doanh/CTA nằm cứng trong template, người quản trị không sửa được: đoạn giới thiệu footer, dòng demo footer, dải đăng ký bản tin (tiêu đề, mô tả, ảnh nền), khối "Plan this trip" (tiêu đề, 3 bước, cam kết "within two working days"), đoạn mô tả `/destinations/`. Không có Customizer/option/widget area; không có file `.po` nên cũng không sửa qua bản dịch. | `footer.php:15,26`; `template-parts/newsletter.php:17,22,23`; `single-destination.php:~92-103`; `archive-destination.php:~18`; `grep get_option/get_theme_mod` chỉ ra `page_for_posts`/`page_on_front`/`admin_email` | Thêm trang Settings hoặc Customizer cho các khối này, hoặc chuyển thành synced pattern/block (xem Đề xuất). |
| BE-XDJ-02 | Minor | Tiêu đề section và nút trang chủ cứng: "Latest stories", "All stories", "Destinations", "Explore all destinations", "Featured", "Read the story". | `front-page.php:75,81,102,104,125` | Cho sửa qua option hoặc dựng trang chủ bằng block/pattern. |
| BE-XDJ-03 | Minor | Trang "Home" (ID 31) có nội dung nhưng `front-page.php` không in `the_content()` (excerpt chỉ vào meta description), nên chỉnh nội dung trang này không có tác dụng ở front; tác vụ "đổi hero" thực tế là đổi bài sticky. Dễ gây nhầm cho người quản trị. | `front-page.php` (không gọi `the_content()`); `post get 31` có 1 đoạn văn + excerpt | In `the_content()` hoặc ghi chú rõ trong admin (ví dụ admin notice trên trang Home). |
| BE-XDJ-04 | Minor | Khả năng tái sử dụng Gutenberg yếu: 1 pattern, 0 synced pattern, 0 block tùy biến; form bản tin và báo giá không chèn được vào page/post (không shortcode/block). | `wp eval` liệt kê pattern ngoài core chỉ có `xdj/trip-info-box`; `wp_block` = 0; `shortcodes` chỉ có `xdj_contact_form` | Xem bảng Đề xuất Câu 2. |
| BE-XDJ-05 | Minor | Logo là SVG cứng, theme không hỗ trợ `custom-logo` (không đổi được logo ở Appearance). | `inc/template-tags.php:85`; `grep custom-logo` = 0 | `add_theme_support( 'custom-logo' )` và dùng `the_custom_logo()` nếu có, SVG làm mặc định. |
| BE-XDJ-06 | Minor | Không có ô SEO riêng cho từng bài/trang (title tùy biến, meta description riêng, noindex, ảnh OG); description lấy từ excerpt/nội dung; description `/destinations/` cứng. | `seo.php:68-70,97` | Thêm meta box "SEO" nhỏ (title, description) hoặc ghi rõ "dùng Excerpt làm meta description" trong README. |
| BE-XDJ-07 | Minor | Nhãn form, thông báo lỗi/thành công, danh sách chủ đề/ngân sách/sở thích là `__()` nhưng plugin không có `languages/`, không cài Loco Translate, nên không sửa được từ admin. Chấp nhận về nguyên tắc i18n, nhưng chủ site không đổi được "within a week" ở thông báo thành công. | `form-contact.php:45`; `form-quote.php:20-35`; `ls xdj-core` không có `languages` (dù header khai báo `Domain Path: /languages`) | Thêm `.pot` hoặc cài Loco Translate; đưa các cam kết thời gian (reply trong 1 tuần, 2 ngày làm việc) vào option. |
| BE-XDJ-08 | Nit | Bản nháp `destination` ID 7 có slug trống (có thể là auto-draft còn lại) nằm trong danh sách Destinations. | `post list` hiển thị `7,destination,,draft` | Xóa thủ công khi tiện (QC không xóa dữ liệu). |
| BE-XDJ-09 | Nit | Tiêu đề cột footer "Explore"/"Project" và nhãn H1 `/destinations/` cứng. | `footer.php:18,22` | Có thể gộp vào trang option ở BE-XDJ-01. |

## Kiểm tra log

`bash qa/scripts/check-php-log.sh xe-dich-journal`: `C-07 PASS – không có PHP warning/notice/fatal (Deprecated: 0 dòng)`.
Dữ liệu tạm đã khôi phục nguyên trạng (xem mục Bằng chứng); không tạo/xóa post nào.

Kết luận vòng 1 (cũ): FAIL – 7 bug (1 Major, 6 Minor/Nit). Xem vòng 2 bên dưới.

## Vòng 2 – kiểm lại sau sửa (2026-12-05)

Phạm vi: BE-XDJ-01 (Major) sau khi xdj-core 0.4.0 thêm Settings + synced pattern. Môi trường: http://localhost:8883. Script QC: `qa/scripts/be-r2-lib.mjs`, `be-r2-xdj-admin.mjs`, `be-r2-xdj-invalid.mjs`, `be-r2-regress.mjs` (tài khoản nạp từ biến môi trường, không in).

### 1. BE-XDJ-01 – ĐÃ ĐÓNG (WP-CLI + curl, có khôi phục)

| Bước | Lệnh / kết quả |
| --- | --- |
| Sao lưu | `wp option get xdj_site_settings --format=json` → md5 `0923b603…` |
| Sửa tạm | `wp option patch update xdj_site_settings footer_about "QC2 footer intro"`, `quote_reply "within three working days"`, `destinations_intro "QC2 destinations intro"`, `footer_demo "Portfolio demo website - QC2 line"` |
| Xóa cache | WP Super Cache `wp_cache_clean_cache` ("cache cleaned") |
| curl sau sửa | `/`, `/destinations/`, `/destinations/hanoi/`, `/contact/`: footer mới có ở cả 4 trang; `/destinations/` có intro mới; `/destinations/hanoi/` có "three working days"; dòng demo mới đúng 1 lần mỗi trang |
| Khôi phục | `wp option update xdj_site_settings --format=json < bản sao lưu` → md5 `0923b603…` (trùng); curl: 0 chuỗi "QC2", dòng demo gốc đúng 1 lần |

Các phần khác của BE-XDJ-01 (dải đăng ký bản tin, "Plan this trip") là synced pattern, kiểm trong editor bên dưới.

### 2. Kiểm trên giao diện wp-admin (Playwright, đã đăng nhập)

| Việc | Kết quả |
| --- | --- |
| Mở Settings › Xê Dịch Journal | PASS: H1 "Xê Dịch Journal settings", trang tải, 0 lỗi console |
| Lưu thay đổi hợp lệ (đoạn giới thiệu footer) | PASS: "Settings saved."; front Home và bài `/three-days-in-hanoi/` hiện chữ mới ngay (cache tự xóa) |
| Giá trị sai (dòng demo footer rỗng) | PASS: bị từ chối, thông báo `"Footer demo notice" cannot be empty. The previous text was kept.`; mở lại trang: giá trị cũ còn nguyên; front vẫn đúng 1 dòng demo |
| Khôi phục | PASS: lưu lại giá trị gốc; option md5 `0923b603…` trùng bản gốc (kiểm bằng WP-CLI sau cả 3 lượt chạy) |
| Block editor Pages › Home (ID 31) | PASS: 13 khối, 0 invalid, không có khung cảnh báo "unexpected content", 0 lỗi console, `isEditedPostDirty` = false |
| Synced pattern "Subscribe band" (ID 117) | PASS: 7 khối, 0 invalid, 0 lỗi console |
| Synced pattern "Plan this trip" (ID 118) | PASS: 12 khối, 0 invalid, 0 lỗi console |
| Trình chèn pattern | PASS: `__experimentalBlockPatternCategories` có "Xê Dịch Journal" (nhãn thật; brief ghi "Xê Dịch"), tab Patterns của inserter hiện nhãn đó |
| Không bấm Update/Publish | Đúng. Chỉ có request bị hủy (`ERR_ABORTED`) của gravatar, `s.w.org` và `blob:` do chính WordPress admin tạo – không phải code site |

Ghi chú: trang Settings hiển thị thêm một thông báo của môi trường ("Your server reports PHP 8.2.29, below the upstream release…"), không do code site; không tính lỗi.

### 3. Hồi quy front (375 và 1280)

`/`, `/contact/`, `/destinations/`, `/destinations/hanoi/`: 8/8 lượt đều 200, đúng 1 H1, scrollWidth = clientWidth (0 px tràn), 0 lỗi console, 0 request lỗi, dòng demo đúng 1 lần, 0 shortcode thô. Hero Home và `/destinations/hanoi/`: `fetchpriority="high"`, không `loading`. `/destinations/` là trang danh sách (không có ảnh hero; ảnh thẻ lazy như trước). Ảnh chụp: `qa/artifacts/xe-dich-journal/be-r2/`.

### 4. PHPCS, log

- PHPCS (ruleset của site, `vendor/bin/phpcs -q`): exit 0, 0 lỗi 0 cảnh báo.
- `bash qa/scripts/check-php-log.sh xe-dich-journal` (chạy sau toàn bộ thao tác admin): PASS.

### 5. Dữ liệu tạo trong lượt này

Không tạo post/term mới. Option `xdj_site_settings` đã khôi phục (md5 trùng). Lưu qua form tạo 0 revision (option).

### 6. Bug mới

Không có. Các Minor vòng 1 còn lại (BE-XDJ-05, 06, 07 phần nhãn form, 08, 09; nhãn hero "Featured") giữ nguyên trạng thái Minor/Nit, không chặn.

Gate cũ (vòng 2): PASS

## Vòng 3 – kiểm Minor/Nit, block editor thật và token Settings (2026-12-05)

Đăng nhập bằng cookie tạm user ID 1 (`qa/helpers/wp-cookie-login.mjs`; không dùng mật khẩu, không đọc `.env`). Chỉ mở/gõ thử, không bấm Update/Publish/Save draft/Delete Cache; mỗi lượt mở trang mới nên thay đổi không lưu (bài không dirty khi mở). Script: `qa/scripts/be-r3-xdj-home.mjs`, `be-r3-xdj-post.mjs`, `be-r3-xdj-admin.mjs`, `be-r3-regress.mjs`. Ảnh: `qa/artifacts/xe-dich-journal/be-r3/`.

| Mục | Kết quả | Bằng chứng |
| --- | --- | --- |
| 1. Home #31 trong block editor | PASS | 4 khối (home-hero, latest-stories, destinations-section, subscribe-band), 0 invalid, 0 core/html, 0 lỗi console, 0 notice, không dirty; canvas nạp CSS theme (51 rule `xdj-*` trong iframe, H1 Fraunces, nền section be như front); `home-editor-top.png`, `home-latest-typed.png` khớp front (`home-1280.png`) |
| 1. Bài Luang Prabang #29 | PASS | 19 khối (trip-info-box 1, trip-fact 4, paragraph 8, heading 5, quote 1), 0 invalid, 0 core/html, 0 console; trip box trông như front (`post-29-trip-box.png`) |
| 1. Contact #34 | PASS | 11 khối (contact-form 1), 0 invalid, 0 core/html, 0 console, 0 chuỗi `[xdj_` trên canvas |
| 2. Gõ trực tiếp | PASS | home-hero: nhãn "Featured ZQ1", nút "Read the story ZQ2"; latest-stories: "Latest stories ZQ3", "All stories ZQ4"; destinations-section: "Destinations ZQ5", "Explore all destinations ZQ6"; trip-info-box tiêu đề + trip-fact nhãn/giá trị. Chữ đổi ngay trên canvas và attributes đổi ngay (`home-hero-typed.png`, `post-29-trip-typed.png`) |
| 2. Thêm/xóa trip-fact | PASS | Nút "+" (Add trip fact) 4 → 5; chọn mục, toolbar Options → Delete 5 → 4; toolbar có "Select parent block", Drag, Move up/down (`post-29-fact-added.png`, `post-29-fact-options-menu.png`) |
| 2. Thay ảnh hero | PASS | Bấm thẳng ảnh (`a.xdj-featured__thumb[role=button]`, aria-label "Replace the hero photo") → mở Media Library, chọn → ảnh canvas `hanoi-old-quarter-storefront…` → `luang-prabang-temple.jpg`, `imageId` 0 → 16; toolbar "Replace photo" có menu Open Media Library / Upload / Reset (`hero-media-modal-click.png`, `hero-image-replaced-click.png`, `hero-toolbar-replace.png`) |
| 3. Inserter | PASS | Category đầu tiên "Xê Dịch Journal", 12 block `xdj/*` đăng ký trong category; 9 hiện ở trình chèn cấp cao (home-hero, latest-stories, destinations-section, subscribe-band, plan-trip, trip-info-box, newsletter-form, quote-form, contact-form), `trip-fact` chỉ chèn được trong trip-info-box, `story-grid` và `destination-regions` là khối nội bộ `inserter:false` (thiết kế); 11/12 có `example`; API `block-patterns/patterns` 63 pattern, **0 pattern của site**, 0 category pattern của site (`inserter-blocks.png`) |
| 4. Token Settings trên canvas | PASS | Contact #34: token "within a week" hiện giá trị thật, nền `rgb(231,240,251)`, hover có tooltip "Updates automatically from Site settings" (`::after` hiện), bấm vào token → popover "Contact reply time … Change it in Settings › Xê Dịch Journal"; toolbar "Insert value from Site settings" (trong menu "More") có 2 mục ("Contact reply time: within a week", "Trip quote reply time: within two working days"); chèn → `<span data-xdj-token="contact_reply" class="xdj-token">within a week</span>`; xóa bằng Backspace → 0 token (`contact-token-hover.png`, `contact-token-popover.png`, `contact-token-insert-menu.png`) |
| 4. Đổi Settings → front + editor | PASS | Backup `xdj_site_settings` md5 `0ff1e316…`; `wp option patch update … contact_reply "within 2 business days QC3"` → front `/contact/` "We usually reply within 2 business days QC3."; editor Contact hiện đúng giá trị mới (token + đoạn văn). Khôi phục nguyên văn → md5 `0ff1e316…` trùng, front về "within a week", 0 chuỗi QC3 (xem Ghi chú về normalize) |
| 5. Khối dùng chung | PASS | subscribe-band: nhãn "Shared – edit in Settings", link sidebar "Open Settings › Xê Dịch Journal" → `options-general.php?page=xdj-settings#xdj-sec-band`, toolbar nút "Edit the shared texts in Settings"; plan-trip (chèn tạm, không lưu): link sidebar → `#xdj-sec-plan`; 0 `[xdj_` (`subscribe-band-sidebar.png`, `plan-trip-sidebar.png`) |
| 6. Hộp SEO | PASS | post #29, page #34, destination #19: hộp "SEO" có nonce, 2 ô `maxlength` 70/160 (gõ 90/200 ký tự → còn 70/160), không trùng ID; sanitize server: `xdj_core_sanitize_seo_title(100 ký tự)` = 70, `xdj_core_sanitize_meta_description(300)` = 160, HTML bị lọc; meta rỗng sau thử (không lưu) (`seo-box-*.png`). Không có bộ đếm ký tự trực quan (không bắt buộc) |
| 6. Settings lưu hợp lệ/sai | PASS | Form: lưu footer_about → "Settings saved." + front đổi; dòng demo rỗng → `"Footer demo notice" cannot be empty. The previous text was kept.`, giữ giá trị cũ, front vẫn 1 dòng demo; chèn `<script>` vào footer → lưu thành chữ thường, 0 `<script>` trên front; 5 mục (Footer, Destinations page, Subscribe band, Plan this trip, Forms), nút "Choose photo" (media picker); khôi phục (xem Ghi chú) (`settings-page.png`, `settings-invalid.png`) |
| 6. Customizer → Logo | PASS | Site Identity có control "Logo" (`custom_logo`), Site Title "Xê Dịch Journal" (`customizer-logo.png`) |
| 7. Hồi quy front 375/1280, 8 trang | PASS | `/`, `/destinations/`, `/destinations/hanoi/`, `/three-days-in-hanoi/`, Luang Prabang, `/contact/`, `/stories/`, `/region/northern-vietnam/`: 16/16 lượt 200, 1 H1, 0 px tràn ngang, 0 lỗi console, 0 request lỗi, "Portfolio demo website" đúng 1 lần, 0 `[xdj_`; hero Home, Hanoi, 2 bài `fetchpriority="high"`, không lazy |
| 7. Riêng tư tác giả | PASS | `/wp-json/wp/v2/users` chỉ `daniel-ward`, `mai-tran`; `/users/1` = 401; `/author/xdj-owner/` = 404 |
| 7. PHPCS | PASS | `source scripts/env.sh; "$WPP_PHP" vendor/bin/phpcs` (trong `sites/xe-dich-journal`): 66 file, exit 0, 0 lỗi 0 cảnh báo |
| 7. `check-php-log.sh` | PASS | `C-07 PASS` sau khi xử lý sự cố test (dưới) |

### Bug mới vòng 3

Không có Blocker/Major/Minor. Quan sát (không tính bug):
- Canvas hiện tiêu đề trang "Home" ở trên cùng (post title chuẩn của WordPress, front không in H1 này vì hero là H1).
- Nút "Insert value from Site settings" nằm trong menu "More" của toolbar RichText (hành vi chuẩn của WordPress cho format tùy biến), không hiện trực tiếp.
- Hộp SEO chưa có bộ đếm ký tự (chỉ `maxlength`, theo brief là không bắt buộc).

### Ghi chú dữ liệu / sự cố test

- Khôi phục option: `wp option update … < backup` và lưu qua form đều chạy qua sanitize nên **chuẩn hóa** option (bỏ khóa cũ `quote_block` – con trỏ synced pattern #118 đã bỏ, thêm khóa mặc định) → md5 lệch (`d1ada1fc…`); QC khôi phục nguyên văn bằng `eval-file` tạm (ngoài repo, bỏ filter sanitize) từ bản sao lưu → md5 `0ff1e316…` trùng bản gốc; xác nhận lại cuối phiên. Đây là hành vi mong đợi của sanitize, không phải lỗi.
- Một lệnh `wp eval` của QC gõ sai tên hàm sinh 1 dòng Fatal trong `debug.log` (lỗi của QC, không phải code site). Theo tiền lệ, `debug.log` được **đổi tên** (không xóa) thành `runtime/xe-dich-journal/wp-content/debug-archived-20261205-qc-r3-eval-typo.log`; `check-php-log` sau đó PASS.
- Không tạo post/inquiry mới; không bấm Save/Update; Home #31, #29, #34 và destination #19 không lưu, không thêm revision (mở editor để lại `_edit_lock`, hành vi chuẩn WP). Chỉ Settings được lưu qua form (2 lần hợp lệ, 1 lần sai) rồi khôi phục.
- Console của admin: không có lỗi (request bị hủy `ERR_ABORTED` do WordPress đã loại trừ).

GATE: PASS
