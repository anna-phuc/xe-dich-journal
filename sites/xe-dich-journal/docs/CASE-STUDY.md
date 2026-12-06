# Case study – Xê Dịch Journal (draft)

Portfolio demo website – not a real business. The magazine, its writers and its stories are fictional.

## Problem

A travel magazine for international visitors to Vietnam needs:

- a calm, fast reading experience on phones;
- destination guides that keep their data when the theme changes;
- solid SEO without a heavy SEO plugin;
- contact, newsletter and trip quote forms that are safe against spam;
- an admin a non-developer can use (block editor only, no page builder).

## Solution

- **Theme:** the GeneratePress parent theme with a hand-coded child theme, `xdj-child`. It has its own templates for every view, design tokens, self-hosted Fraunces + Inter fonts and no CSS framework.
- **Data plugin:** `xdj-core` holds the `destination` post type, the `region` taxonomy and the trip meta. Because the data lives in the plugin, switching to a default theme keeps all 6 destinations.
- **SEO written by hand:** meta description, Open Graph, JSON-LD `Article` + `BreadcrumbList`, noindex on search, and a users sitemap limited to the fictional authors. The visible breadcrumb is built from the same trail as the JSON-LD.
- **Forms:** contact, newsletter and quote forms post to `admin-post.php`.
  - Spam protection: nonce, honeypot, signed 3-second time trap, rate limits on a keyed hash of the IP (IPv6 /64). The raw IP is never stored.
  - Hardening: string-only input, a capped read-once state for failed submissions, Post/Redirect/Get.
  - Storage: entries are saved as a private `xdj_inquiry` post that only administrators can see. The site owner is notified with `wp_mail()`.
- **Motion and performance:** scroll reveal, a back-to-top button and parallax bands, all switched off with `prefers-reduced-motion`. The hero image is preloaded with the same `srcset`/`sizes` as the `<img>`, phones get a 720 px image size, the above-the-fold fonts are preloaded and the CSS is minified.
- **Change request CR-01**, requested by the owner after the first review: comments switched off, real forms, the quote form, light motion and a rebalanced hero.

## Hand-coded parts

See the table "Hand-coded features" in `../README.md`. In short:

- 15+ templates;
- 2 meta boxes with nonce and capability checks;
- an SEO module;
- breadcrumb, share buttons (no third-party script) and a block pattern;
- 3 forms plus the admin Inquiries screen;
- table of contents and reading time;
- related content;
- motion.js (2.6 KB);
- performance helpers;
- a seed script that rebuilds the whole site idempotently;
- PHPCS (WordPress Coding Standards 3) passing with exit code 0.

## Results

| Measure | Before | After | How it was measured |
| --- | --- | --- | --- |
| Lighthouse mobile, story `/three-days-in-hanoi/` – Performance | 82 (first QC) | 97 (Reviewer re-run, LCP 2.6 s, CLS 0); QC run: 100 | `npx lighthouse --form-factor=mobile`, local PHP server without gzip |
| Lighthouse mobile, home – Performance | 93 | 94–99 (Builder 94, QC 99), CLS 0 | same |
| Accessibility / SEO / Best Practices (story, home, Hanoi) | 100 / 92 / 100 | 100 / 100 / 100 | Lighthouse + axe (0 serious/critical) |
| Automated tests | – | 277 + 29 Playwright tests pass at 375/768/1280/1920 px | `qa/` |
| PHP warnings with `WP_DEBUG` on | – | 0 | `qa/scripts/check-php-log.sh` |
| PHPCS (WordPress rules) | – | 0 errors, 0 warnings | `vendor/bin/phpcs` |
| PageSpeed Insights (mobile, real hosting) | – | [đo sau khi deploy] | pagespeed.web.dev on the Vercel URL |
| LCP on real hosting | – | [đo sau khi deploy] | PageSpeed Insights |
| Rich Results Test (Article, BreadcrumbList) | – | [đo sau khi deploy] | search.google.com/test/rich-results |
| Time spent | – | [người dùng điền] | – |

## What was left out on purpose

- No shop, no payment, no real booking and no newsletter service.
- Comments are off.
- The public Vercel copy is a static export: forms and search only work in the full WordPress build (see the demo video, link to be added).
