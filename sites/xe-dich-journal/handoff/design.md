# Design – Xê Dịch Journal

Hướng: tạp chí du lịch tối giản. Nền trắng ngà, chữ đen than, điểm nhấn cam đất (terracotta). Tiêu đề Fraunces lớn, nội dung Inter 18 px, cột đọc 680 px (~66 ký tự). Tiếng Anh (en_US). Không framework CSS, không JS trang trí (menu mobile và mục lục dùng `<details>`).

## Tokens (màu, font, cỡ chữ, spacing, bo góc, breakpoint) – nguồn: design/tokens.json
Builder dùng `design/theme.json.partial` (gộp vào `theme.json` của `xdj-child`, GeneratePress 3.6) và biến CSS trong wireframe (khối `:root`).

| Nhóm | Giá trị |
| --- | --- |
| Nền / surface / surface-alt | `#FAF7F0` / `#FFFFFF` / `#F1EBDD` |
| Chữ / chữ phụ | `#24211E` / `#5C564E` |
| Accent (link, nút chính) / hover | `#B1471F` / `#8F3A18`; accent trên nền tối `#E8885A` |
| Viền trang trí / viền ô nhập | `#DDD5C4` / `#8A8276` |
| Footer nền / chữ / chữ phụ | `#24211E` / `#E9E3D6` / `#B9B1A3` |
| Trạng thái | success `#2F6B3F`, error `#A32A2A`, focus ring `#1F5FBF` (3px, offset 2px) |
| Font | Heading Fraunces 600/700; body+UI Inter 400/500/600. Đúng 2 họ. |
| Cỡ chữ (mobile / desktop) | sm 16/16, base 18/18, lg 20/21, xl 24/26, 2xl 28/36, 3xl 34/44, 4xl 40/60 (px). Không chữ nào dưới 16 px. |
| Line-height | body 1.7, UI 1.5, heading 1.15, display 1.08 |
| Spacing | bước 8 px (8, 16, 24, 32, 40, 48, 64, 80, 96); gutter 20 / 32 / 40 px |
| Bo góc | 4 (nút, input), 8 (card, ảnh), 16, pill 999 (chip, tag) |
| Breakpoint | 375 / 768 / 1280 / 1920; mobile-first, media query `min-width` 768, 1024 (hiện menu ngang), 1280; container tối đa 1200 px |
| Độ rộng | bài viết 680 px; hero bài 1040 px; wide 1200 px |

### Font: tự host (khuyến nghị) – cách lấy file
Các file đã tải sẵn trong `design/assets/fonts/` (variable woff2, subset latin + vietnamese, tổng ~146 KB) cùng `fonts.css` có `@font-face` + `unicode-range`. Builder chép vào `xdj-child/assets/fonts/`. Nếu cần tải lại: mở `https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400..700&family=Inter:wght@400..600&display=swap` bằng User-Agent trình duyệt hiện đại, chọn các khối chú thích `/* latin */` và `/* vietnamese */`, tải URL `fonts.gstatic.com/...woff2` trong từng khối. Preload chỉ `fraunces-var-latin` và `inter-var-latin`; `font-display: swap`. Nếu site không bao giờ dùng tiếng Việt có dấu trong nội dung, có thể bỏ 2 file vietnamese (tên thương hiệu "Xê Dịch" cần chúng, nên giữ).

## Độ tương phản đã kiểm (công thức WCAG 2.x, tính bằng script)
| Cặp màu | Tỷ lệ | Đạt AA? |
| --- | --- | --- |
| Chữ `#24211E` trên nền `#FAF7F0` | 15.0:1 | Có (AAA) |
| Chữ trên surface-alt `#F1EBDD` | 13.5:1 | Có |
| Chữ trên trắng `#FFFFFF` | 16.0:1 | Có |
| Chữ phụ `#5C564E` trên nền | 6.8:1 | Có |
| Chữ phụ trên surface-alt | 6.1:1 | Có |
| Link/eyebrow accent `#B1471F` trên nền | 5.2:1 | Có |
| Accent trên surface-alt | 4.7:1 | Có (sát ngưỡng, chỉ dùng cho chữ đậm 16px+) |
| Trắng trên nút accent `#B1471F` | 5.5:1 | Có |
| Trắng trên nút hover `#8F3A18` | 7.5:1 | Có |
| Accent hover `#8F3A18` trên nền | 7.0:1 | Có |
| Chữ footer `#E9E3D6` trên `#24211E` | 12.5:1 | Có |
| Chữ phụ footer `#B9B1A3` trên `#24211E` | 7.5:1 | Có |
| Accent sáng `#E8885A` trên `#24211E` | 6.2:1 | Có |
| Viền ô nhập `#8A8276` trên nền (thành phần UI, cần 3:1) | 3.5:1 | Có |
| Success `#2F6B3F` / Error `#A32A2A` trên nền | 6.0:1 / 6.7:1 | Có |
| Focus ring `#1F5FBF` trên nền (cần 3:1) | 5.7:1 | Có |

Viền `#DDD5C4` chỉ trang trí (không mang thông tin). Không dùng accent làm chữ trên ảnh.

## Wireframe
HTML tĩnh, CSS nhúng trong file (dùng đúng tokens), nội dung tiếng Anh thật, mở bằng `file://`. Ảnh và font tham chiếu `../assets/`. Chụp bằng Playwright (full page). Đã kiểm bằng script: không tràn ngang (scrollWidth = viewport) và không có chữ < 16 px ở cả 375 và 1280.

| File | Trang | Ảnh chụp 375 / 1280 | Ghi chú responsive |
| --- | --- | --- | --- |
| design/wireframes/home.html | Home (`front-page.php`) | shots/home-375.png / home-1280.png | Featured: 1 cột (chữ rồi ảnh) dưới 1024, 2 cột ≥1024. Lưới bài 1 / 2 / 3 cột. Region 1 cột / 3 cột từ 768. |
| design/wireframes/single-post.html | Single post | shots/single-post-375.png / single-post-1280.png | Cột đọc 680 px canh giữa; ảnh hero 1040 px; mục lục `<details open>`; chia sẻ: nút xuống dòng. Không có subscribe band (chỉ footer). |
| design/wireframes/archive-destination.html | Destinations archive; cũng dùng cho `taxonomy-region.php` | shots/archive-destination-375.png / -1280.png | Chip lọc region xuống dòng; thẻ 1 / 2 / 3 cột. |
| design/wireframes/single-destination.html | Destination single | shots/single-destination-375.png / -1280.png | Trip Info xếp dưới ảnh trên mobile, cột phải từ 1024. |
| design/wireframes/category.html | Category / tag / author / search results | shots/category-375.png / -1280.png | Lưới bài + phân trang. Tag, author, search dùng lại component này (search thêm form + số kết quả). |
| design/wireframes/404.html | 404 | shots/404-375.png / -1280.png | Một cột, form tìm kiếm + 3 bài gợi ý. |

Trang không có wireframe riêng (About, Contact, About this project, Privacy) dùng cột `.prose` 680 px + component form/nút bên dưới; Contact dùng `.field` + nút `.btn`.

Lưu ý kỹ thuật cho Builder: section nền `surface-alt` trong single-destination.html dùng margin âm chỉ để minh họa; khi dựng, đặt section full-bleed ngoài container.

## Component (nút, card, form, header, footer có dòng demo)
- **Header**: cao tối thiểu 72 px, nền bg, viền dưới 1px `border`. Trái: dấu X (SVG) + wordmark "Xê Dịch" (Fraunces 700) + "Journal" (Fraunces, accent). Giữa/phải: menu ngang ≥1024 (Home, Destinations, Stories có dropdown 5 chuyên mục, About, Contact), mục hiện tại gạch chân accent 2px. Phải: nút tìm kiếm 48×48 (icon search). Dưới 1024: nút menu (`<details>` không JS) mở panel đầy chiều rộng, Stories kèm 5 link con. Có "Skip to content".
- **Nút**: chính = nền accent, chữ trắng 16px/600, cao ≥48px, padding 12×24, bo 4px, hover `accent-dark`, tùy chọn icon arrow-right 20px. Phụ = viền 2px đen than, trong suốt, hover đảo màu. CTA mỗi trang chỉ 1 nút chính ("Read the story", "Subscribe", "Post comment", "Send message", "Back to home" là nút phụ ở 404).
- **Card bài**: ảnh 3:2 bo 8px, eyebrow chuyên mục (chữ hoa 16px, accent, letter-spacing .08em), tiêu đề Fraunces 24–26px, trích đoạn 16px muted, meta (tác giả, icon clock + phút đọc). Hover: tiêu đề gạch chân + đổi `accent-dark`. Toàn bộ card chỉ một link tiêu đề (ảnh `aria-hidden`).
- **Card điểm đến**: nền trắng, viền 1px, bo 8px, ảnh 3:2 sát mép, thân padding 24px: region, tên (h3), best time (icon calendar), cost (icon wallet). Hover đổ bóng nhẹ.
- **Form**: label phía trên 16px/500; input cao ≥48px, nền trắng, viền `border-strong` 1px, bo 4px; textarea 160px; focus = outline 3px `focus`; lỗi: chữ `error` + `aria-describedby`, không chỉ dựa vào màu. Ô honeypot ẩn bằng CSS (Builder).
- **Subscribe band** (chỉ home): nền `footer-bg`, tiêu đề trắng, form email + nút chính; dòng "Demo form: nothing is stored or sent."
- **Footer**: nền `footer-bg`, 3 cột (giới thiệu, Explore, Project), link chữ `footer-text`, hover accent sáng. Dòng demo bắt buộc ở đáy mọi trang: **"Portfolio demo website – not a real business"**.
- **Khác**: breadcrumb (16px, muted, ngăn bằng "/"), chip lọc (pill, mục hiện tại nền đen than), tag (pill viền), phân trang (ô 48px), mục lục `<details>` nền surface-alt, blockquote (viền trái accent 4px, Fraunces italic), hộp tác giả (avatar SVG tròn nền accent + chữ cái), khối "Related destination", bình luận (danh sách + form).

## Logo, icon, ảnh (nơi dùng, alt gợi ý, nguồn – xem design/assets/CREDITS.md)
- `design/logo.svg`: dấu X hai nét (đen than + cam) + wordmark. Text SVG dùng Fraunces có fallback; khi dựng nên render wordmark bằng HTML text (đã làm trong wireframe) và chỉ dùng SVG cho dấu X. Dùng trong header/footer, alt "Xê Dịch Journal".
- `design/favicon.svg`: X trên ô vuông bo đen than. Cần thêm `favicon.ico`/PNG 180 nếu muốn (không bắt buộc cho demo).
- `design/icons/` (13 file, 24×24, stroke 1.75, `currentColor`, tự vẽ kiểu Lucide): search, menu, close, clock (phút đọc), map-pin, share, link (copy link), facebook (chia sẻ), arrow-right (CTA, link), chevron-down, calendar (ngày, best time), wallet (cost/day), route (getting around). Trang trí: `aria-hidden="true"`; nút chỉ có icon phải có `aria-label`. Khuyến nghị inline sprite `<symbol>` như wireframe để không phát sinh request.
- `design/assets/` 11 ảnh Unsplash (1600 px, 5.3 MB tổng; Builder nên tạo bản 800/1200 px và JPEG/WebP q≈75 khi import; WordPress tự sinh cỡ):

| Ảnh | Dùng cho | Alt gợi ý |
| --- | --- | --- |
| hanoi-old-quarter-storefront.jpg | Hanoi, bài 1 | "Lantern-lit tea shop window in Hanoi's Old Quarter" |
| sapa-rice-terraces.jpg | Sapa, bài 2 | "Terraced rice fields and a stream near Sapa" |
| ha-long-bay-boats.jpg | Bài 3 | "Boats on the turquoise water of Ha Long Bay" |
| hoi-an-yellow-street.jpg | Hoi An, bài 4 | "Yellow-walled street in Hoi An hung with silk lanterns" |
| hai-van-pass-road.jpg | Bài 5 (và gợi ý cho bài 12) | "A road climbing the Hai Van Pass" |
| pho-bowl.jpg | Bài 6 | "A bowl of noodles with herbs and chopsticks" |
| mekong-delta-rowboat.jpg | Mekong Delta, bài 7 | "Rowboats on a palm-lined Mekong Delta canal" |
| saigon-skyline-river.jpg | Ho Chi Minh City, bài 8 | "Saigon skyline beside the river" |
| luang-prabang-temple.jpg | Bài 9 | "Red and white temple in Luang Prabang" |
| angkor-wat-sunrise.jpg | Bài 10 | "Angkor Wat reflected in water at sunrise" |
| da-nang-dragon-bridge.jpg | Da Nang | "Dragon Bridge lit up in Da Nang" |

  Bài 11 (e-visa) và 12 (packing) chưa có ảnh riêng: dùng lại hai ảnh trên (gợi ý sapa-rice-terraces và hai-van-pass-road) hoặc SVG trừu tượng. Ảnh avatar tác giả: SVG tròn nền accent + chữ cái (như wireframe).
- Ảnh hero/featured: `fetchpriority="high"`, không lazy; mọi ảnh khác `loading="lazy"`, luôn có `width`/`height`.

## Hiệu năng (mục tiêu Lighthouse mobile bài viết ≥ 90)
2 họ font, 4 file ~146 KB, preload 2 file latin; không JS trang trí; CSS nhúng/ một file nhỏ, không framework; ảnh hero có kích thước và `fetchpriority`; menu mobile và mục lục dùng `<details>`; ảnh hero bài ở tỷ lệ 3:2 cố định để tránh CLS. Chưa chạy Lighthouse ở bước thiết kế (wireframe tĩnh), việc đó thuộc T13.

## Công cụ chụp ảnh
`npx playwright screenshot` bị lỗi vì phiên bản mới cần trình duyệt chưa cài (không cài gói mới theo ràng buộc). Thay thế: dùng module `playwright` đã có trong cache npx với chromium-headless-shell 1248 đã cài sẵn (script ở thư mục tạm, không nằm trong repo). Kết quả như lệnh chuẩn (ảnh full page).

## Điểm cần người dùng duyệt
1. Cặp font Fraunces (heading) + Inter (body, UI) và nội dung 18 px: đã chốt Fraunces thay vì Lora vì có trục opsz đẹp ở cỡ lớn.
2. Màu cam đất `#B1471F` (đậm hơn "cam" thông thường để đạt 5.2:1 làm chữ link); tông nền ngà `#FAF7F0`.
3. Ảnh bài 1 (Hanoi) là cửa kính tiệm trà, không phải cảnh phố; có thể đổi ảnh khác ở bước nội dung.
4. Ảnh Unsplash tải bằng CDN (không qua trang unsplash.com vì trang này có chặn bot); tác giả và link ở CREDITS.md. Bài 11, 12 chưa có ảnh riêng.
5. Footer dòng demo và logo wordmark do Designer tự làm, không theo thương hiệu thật.
6. Subscribe form chỉ là giao diện (PLAN không có hệ thống newsletter): Builder quyết định hiển thị hay bỏ.

GATE: PASS
