# Xê Dịch Journal

A minimal travel magazine about Vietnam, built on WordPress with a hand-coded GeneratePress child theme
(`xdj-child`) and a small data plugin (`xdj-core`). Portfolio demo website – not a real business.

- Local URL: http://localhost:8883
- Static preview (Vercel, forms are a demo there: they validate and confirm but send and store nothing): https://xe-dich-journal.vercel.app/
- Stack: WordPress 7.x, PHP 8.2 (the binary bundled with the LocalWP app), SQLite (Database Integration plugin),
  GeneratePress (parent theme). No page builder, no Docker, no Git. Comments are switched off (CR-01).
- Plugins (all free, wordpress.org): `xdj-core` (written for this site) plus, since CR-02, the four plugins allowed
  for every site – UpdraftPlus (backup), Two Factor (2FA), Limit Login Attempts Reloaded (login limits) and
  WP Super Cache (page cache). See "Plugins (CR-02)" below.
- Prefix `xdj_`, text domain `xdj`.

## Screenshots

Full-page captures of the local WordPress site (Playwright, Chrome), saved as JPEG with macOS `sips`
(each ≤ 1280 px wide and ≤ 300 KB) in `docs/screenshots/`. Desktop shots were taken at a 1280 px viewport
and scaled down to keep the files small.

| Home – desktop (1280) | Home – phone (375) |
| --- | --- |
| ![Home page at 1280 px: two-column hero with the featured story, latest stories grid, destinations and Subscribe band](docs/screenshots/home-1280.jpg) | ![Home page at 375 px: hero image above the text, single-column cards](docs/screenshots/home-375.jpg) |

| Story – desktop (1280) | Destination with quote form – desktop (1280) |
| --- | --- |
| ![Luang Prabang story at 1280 px: breadcrumb, reading time, table of contents, "Trip at a glance" box, share buttons and related stories](docs/screenshots/story-1280.jpg) | ![Hanoi destination at 1280 px: trip info box and the "Plan this trip – request a free quote" form with the price estimate](docs/screenshots/destination-quote-form-1280.jpg) |

## Live preview

Static preview (Vercel): https://xe-dich-journal.vercel.app/ – the quote, contact and newsletter forms are a demo there (they validate and confirm but send and store nothing); comments, search and the RSS feed run in the full WordPress build (see *Run it locally* in the [repository README](../../README.md)).

## Layout

```
sites/xe-dich-journal/
  wp-content/themes/xdj-child/     child theme (templates, CSS/JS, display hooks, favicon, image sizes)
  wp-content/plugins/xdj-core/     Destination CPT, Region taxonomy, meta + meta boxes, SEO tags, breadcrumb data,
                                   block pattern, forms + Inquiries
  seed/setup.sh                    configuration (theme, plugins, permalinks, locale, timezone, site name…)
  seed/plugins-config.php          WP Super Cache settings (file-based; run by setup.sh with `wp eval-file`)
  seed/seed.sh                     content: regions, authors, terms, images, destinations, posts, pages, menus
  seed/seed.php                    PHP part of the seed (run by seed.sh with `wp eval-file`)
  seed/content/                    the content itself: site.json (authors, categories, tags, menus),
                                   images.txt (alt + caption), posts/, destinations/, pages/ (Markdown + front matter)
  seed/images/                     photos resized/compressed for import (≤ 1600 px, ≤ 250 KB)
  tools/minify-css.mjs             builds assets/css/*.min.css from the readable stylesheets (Node, no dependencies)
  composer.json, phpcs.xml.dist    PHPCS + WordPress Coding Standards (development only; vendor/ is git-ignored)
runtime/xe-dich-journal/           the WordPress install (not hand-edited; theme/plugin are symlinked into it)
```

## Install from scratch

All commands run from the project root (the folder that contains `scripts/` and `sites/`).

1. Install the LocalWP app (only its PHP 8.2, `wp-cli.phar` and `composer.phar` are used; the scripts find
   PHP under `$HOME/Library/Application Support/Local/lightning-services/php-8.2*`).
2. Create the WordPress install, admin user and symlinks:

   ```bash
   bash scripts/setup-site.sh xe-dich-journal
   ```

   This downloads WordPress + the SQLite plugin from wordpress.org, creates an administrator account
   (a non-default user name; credentials stored in `sites/xe-dich-journal/.env`, never committed) and symlinks
   the code from this folder:

   ```
   runtime/xe-dich-journal/wp-content/themes/xdj-child  -> sites/xe-dich-journal/wp-content/themes/xdj-child
   runtime/xe-dich-journal/wp-content/plugins/xdj-core  -> sites/xe-dich-journal/wp-content/plugins/xdj-core
   ```

3. Start the server in its own terminal tab (Ctrl-C to stop):

   ```bash
   bash scripts/serve.sh xe-dich-journal
   ```

4. Configure the site (safe to run again at any time):

   ```bash
   bash sites/xe-dich-journal/seed/setup.sh
   ```

   Installs and activates GeneratePress, `xdj-child` and `xdj-core` (Antispam Bee, installed by earlier
   versions, is deactivated but kept – comments are off); sets locale `en_US`, timezone `Asia/Ho_Chi_Minh`,
   permalinks `/%postname%/`, site title and tagline; closes comments and pings by default; disables user registration;
   moves "Hello world!" and "Sample Page" to draft (nothing is deleted); checks `DISALLOW_FILE_EDIT` and the
   `WP_DEBUG*` constants in `wp-config.php`.

5. Seed content (safe to run again; existing items are matched by slug/login or by the meta `xdj_seed_key`
   and skipped; nothing is deleted):

   ```bash
   bash sites/xe-dich-journal/seed/seed.sh
   # refresh already-seeded items after editing seed/content/:
   XDJ_SEED_UPDATE=1 bash sites/xe-dich-journal/seed/seed.sh
   ```

   A content file can also carry `rev: <n>` in its front matter: a seeded item whose stored revision
   (`xdj_seed_rev`) is lower is refreshed once on the next normal run. The Contact page gets the
   `[xdj_contact_form]` shortcode (added only when missing). A line `{{trip-info-box}}` in a story becomes
   the `xdj/trip-info-box` block pattern, filled from the `trip_box:` / `trip_note:` front matter
   (used by the Luang Prabang story).

   Creates 2 fictional authors (role `author`, `@xe-dich-journal.test` addresses), 5 categories, 10 tags,
   4 regions, 11 images, 6 destinations, 12 stories (one sticky), the pages Home, Stories (posts page), About,
   Contact, About this project and Privacy Policy (the WordPress default draft is reused), the Primary and
   Footer menus, and sets the static front page. All public content is owned by the fictional authors.

6. Only when updating an install that was seeded **before** theme 0.4.0: create the new 720 × 480 phone image
   size for the existing photos (adds files, deletes nothing). Fresh installs get it on import.

   ```bash
   bash scripts/wp.sh xe-dich-journal media regenerate --only-missing --skip-delete --yes
   ```

WP-CLI for this site: `bash scripts/wp.sh xe-dich-journal <command>`. Emails never leave the machine
(they are written to `runtime/mail/xe-dich-journal/`).

## Development tools

- **Coding standards (PHPCS + WPCS 3, PHPCompatibilityWP)** – from `sites/xe-dich-journal/`, with the PHP 8.2
  and Composer bundled with LocalWP (`source scripts/env.sh` from the project root sets `$WPP_PHP`):

  ```bash
  "$WPP_PHP" /Applications/Local.app/Contents/Resources/extraResources/bin/composer/composer.phar install
  "$WPP_PHP" vendor/bin/phpcs      # rule set: phpcs.xml.dist (WordPress, text domain xdj, prefix xdj_)
  "$WPP_PHP" vendor/bin/phpcbf     # automatic fixes
  ```

  `composer install` only downloads development packages from packagist.org into `vendor/` (git-ignored).
  The theme and plugin pass with 0 errors and 0 warnings; the few `phpcs:ignore` comments each state why.
- **Minified CSS** – edit `assets/css/main.css` / `forms.css`, then run `node sites/xe-dich-journal/tools/minify-css.mjs`
  from the project root. The theme serves `*.min.css` only when it is at least as new as the source file and
  `SCRIPT_DEBUG` is off, so a forgotten rebuild falls back to the readable file instead of stale CSS.

## Data model (`xdj-core`)

- Post type `destination` – archive `/destinations/`, single `/destinations/<slug>/`, REST enabled.
- Taxonomy `region` (hierarchical) – `/region/<slug>/`: Northern, Central, Southern Vietnam, Beyond Vietnam.
- Destination meta (registered with `register_post_meta`, sanitized, shown in REST, edited in a hand-written
  "Trip info" meta box with nonce + capability check): `xdj_best_time`, `xdj_cost_per_day` (USD, integer),
  `xdj_getting_around`.
- Post meta `xdj_destination_id` – links a story to a destination ("Related destination" box on posts).
- Post type `xdj_inquiry` ("Inquiries" in the admin; private, no REST, no sitemap, cannot be created by hand):
  one record per contact message (`[xdj_contact_form]` on /contact/), newsletter sign-up (Subscribe band on the
  home page, one record per email) or trip quote request (form `#quote` on every destination). Meta
  `xdj_inquiry_type` = `contact | quote | newsletter` plus `xdj_inquiry_*` fields; admin list with Type, Name,
  Email, Destination and Date columns, a Type filter and a read-only details box. Only administrators
  (`manage_options`) see the menu and the records.
- Forms post to `admin-post.php`: nonce, honeypot, 3-second time trap, 5 accepted submissions per 10 minutes
  per visitor (keyed hash of the IPv4 address or of the IPv6 /64 network, in a transient; the raw IP is never stored), server-side validation with English messages,
  Post/Redirect/Get. The site owner is notified with `wp_mail()` (recipient filter `xdj_core_form_recipient`);
  locally the email is written to `runtime/mail/xe-dich-journal/`. Quote requests get a reference
  `XDJ-<year><ID>` and a rough estimate (cost per day × days × (adults + 0.5 × children)); no payment,
  no booking, no email to the visitor. On the static (Vercel) copy the forms do not work.
- Input hardening: single fields accept only strings and `interests[]` only whitelisted keys. After a failed
  submission the typed values are kept in a read-once transient (10 minutes, each value cut to its field
  length, at most 8 KB) – only when the nonce, honeypot and time stamp were fine, at most 60 failed
  submissions per 10 minutes per visitor (filter `xdj_core_form_fail_limit`) and at most 500 saved states per
  10 minutes for the whole site (filter `xdj_core_form_state_site_limit`), so rotating addresses cannot fill
  the options table (≈ 4 MB per window at worst). Above the site limit the visitor sees "The form is very busy
  right now…" and the values are not kept. On real hosting, a persistent object cache or a real cron job also
  clears expired transients sooner than WordPress' daily clean-up.
- Client IP for the limits: `REMOTE_ADDR` only (forwarded headers can be forged); IPv6 addresses are grouped
  by /64 and IPv4-mapped IPv6 addresses count as IPv4. If the site is ever
  hosted behind a reverse proxy or CDN, every visitor would share one limit; then return the real client
  IP from the proxy's trusted header with the filter `xdj_core_form_client_ip` – only when you know the
  proxy sets that header.

Data lives in the plugin, so switching themes keeps every destination.

## Image credits

All photos are from Unsplash under the Unsplash License (https://unsplash.com/license): free to use, no
permission needed. They were resized/compressed with macOS `sips` into `seed/images/` (originals in
`design/assets/`, details in `design/assets/CREDITS.md`). Each image's caption on the site carries the credit.

| File | Photographer | Source | Used for |
| --- | --- | --- | --- |
| hanoi-old-quarter-storefront.jpg | Claire (@ngnng) | https://unsplash.com/photos/a-store-front-with-many-items-in-it-XZyRED8aWgU | Hanoi, story 1 |
| sapa-rice-terraces.jpg | Nguyen The Hung (@nguyenthehung) | https://unsplash.com/photos/an-aerial-view-of-a-rice-field-with-a-river-running-through-it-_iWF0PDZNgo | Sapa, story 2, story 12 |
| ha-long-bay-boats.jpg | Marina Lobato (@mlobatopl) | https://unsplash.com/photos/boats-on-turquoise-ha-long-bay-kG7pOXbBfNs | story 3, Subscribe band (home) |
| hoi-an-yellow-street.jpg | Huy Nguyen (@itnguyen135) | https://unsplash.com/photos/yellow-buildings-line-a-street-with-hanging-lanterns-RdvVmVV8zvA | Hoi An, story 4 |
| hai-van-pass-road.jpg | Van Space (@van_space) | https://unsplash.com/photos/GMRliojl9og | story 5 |
| pho-bowl.jpg | Sharon Chen (@sharonchen) | https://unsplash.com/photos/L1ZhjK-R6uc | story 6 |
| mekong-delta-rowboat.jpg | Jack Young (@jackyoung) | https://unsplash.com/photos/B87VRCWmpqU | Mekong Delta, story 7 |
| saigon-skyline-river.jpg | Peter Nguyen (@peterng1618) | https://unsplash.com/photos/high-rise-building-near-body-of-water-during-daytime-soYzQJvctKI | Ho Chi Minh City, story 8 |
| luang-prabang-temple.jpg | Bo Pan (@montager) | https://unsplash.com/photos/a-white-and-red-building-with-a-tree-in-front-of-it-hZLpIrG8Rbo | story 9 |
| angkor-wat-sunrise.jpg | Niels Baars (@nielsbaars) | https://unsplash.com/photos/angkor-wat-temple-complex-at-sunrise-with-reflection-ridd77X1G6Y | story 10 |
| da-nang-dragon-bridge.jpg | allPhoto Bangkok (@allphotobangkok) | https://unsplash.com/photos/a-bridge-that-has-a-lit-up-dragon-on-it-z7pni0pE00M | Da Nang, story 11 |

The Subscribe band background (`xdj-child/assets/img/subscribe-ha-long-*.jpg`, 800 and 1400 px) is the same
Ha Long Bay photo by Marina Lobato, compressed with `sips` and darkened with CSS.

Fonts: Fraunces and Inter (SIL Open Font License 1.1), self-hosted in `xdj-child/assets/fonts/`.
Icons, logo mark and author avatars: drawn for this site (no third-party files).

## Hand-coded features

Everything below is written for this site (no page builder, no SEO/forms/share plugin; backup, 2FA, login limits
and page cache use the four allowed plugins, see "Plugins (CR-02)"):

| Feature | Where |
| --- | --- |
| Templates for every view (home, story, destination, archives, region, search, 404, page), header/footer, inline SVG icon sprite, `<details>` mobile menu and search without JS | `xdj-child/*.php`, `inc/template-tags.php`, `inc/nav.php` |
| Design tokens, type scale, responsive grid (no CSS framework), self-hosted Fraunces + Inter | `xdj-child/assets/css/main.css`, `theme.json`, `assets/fonts/` |
| Destination post type, Region taxonomy, trip meta with nonce/capability-checked meta boxes | `xdj-core/includes/post-types.php`, `meta-boxes.php` |
| Reading time, table of contents on stories with ≥ 3 headings | `xdj-child/inc/reading-time.php`, `inc/toc.php` |
| Related stories / related destination | `xdj-child/inc/related.php`, `template-parts/related-posts.php` |
| Meta description, canonical for archives, Open Graph, JSON-LD `Article` + `BreadcrumbList`, sitemap limited to authors | `xdj-core/includes/seo.php` |
| Visible breadcrumb (`nav.xdj-breadcrumb`, current page `aria-current="page"`), rendered from the same trail as the JSON-LD (`xdj_core_breadcrumb_trail()`) on the `xdj_breadcrumbs` hook | `xdj-child/inc/breadcrumbs.php` |
| Share buttons: Facebook share link (new tab, announced to screen readers), Copy link (`navigator.clipboard` with an `execCommand` fallback and a last-resort selectable field, result in an `aria-live` region), device share sheet where supported; 2 KB deferred script on single stories only | `xdj-child/inc/share.php`, `assets/js/share.js` |
| 12 custom blocks (category "Xê Dịch Journal", edited on the canvas, no build step; the old block patterns are archived in `xdj-core/patterns-archived/`) | `xdj-core/blocks/`, `includes/blocks.php` |
| SEO title and meta description per post, page and destination ("SEO" box) | `xdj-core/includes/seo-fields.php`, `seo.php` |
| Contact, newsletter and quote forms, private Inquiries in the admin (CR-01) | `xdj-core/includes/forms.php`, `form-*.php`, `inquiries.php` |
| Motion: scroll reveal, card hover, back-to-top, parallax bands; all off with `prefers-reduced-motion` (CR-01) | `xdj-child/assets/js/motion.js`, `main.css` |
| Author archive privacy (404 for `?author=N` and authors with no posts), comments switched off (CR-01) | `xdj-core/includes/author-privacy.php`, `comments.php` |
| Performance: hero image preloaded with the same `srcset`/`sizes` as the `<img>`, 720 × 480 phone size at lower JPEG quality, the three above-the-fold font files preloaded, minified CSS, no emoji script, WordPress default presets dropped from the inline global styles | `xdj-child/inc/performance.php`, `inc/setup.php`, `tools/minify-css.mjs` |
| Favicon: the X mark as an inline SVG data URI (no extra request) + 32 px PNG + 180 px Apple touch icon; skipped when a Site Icon is set in the Customizer | `xdj-child/inc/setup.php`, `assets/icons/` |

Naming: plugin functions `xdj_core_*`, theme functions `xdj_child_*`, hooks/options/meta `xdj_*`; the theme only
calls plugin functions behind `function_exists()`, so it keeps working with the plugin switched off.

## Change request CR-01 (2026-12-04)

Requested after the first review (`handoff/CHANGE-REQUEST-01.md`): a real contact form, a one-row Subscribe form
that stores sign-ups, a quote form with a reference number and price estimate on every destination, light motion,
a balanced home hero, and comments switched off (Antispam Bee deactivated, not deleted). All are listed above.

## Plugins (CR-02, 2026-12-04)

The user allowed four free plugins on every site instead of hand-coding these features
(`plan/cross-site-requirements.md` §7, `handoff/CHANGE-REQUEST-02.md`). `seed/setup.sh` only activates and
configures them (it installs from wordpress.org only on a fresh site where they are missing). Local-safe settings:
no account, no Premium or cloud service, no remote storage, no e-mail.

| Plugin | Version | Local settings (set by `seed/setup.sh`) |
| --- | --- | --- |
| UpdraftPlus | 1.26.16 | Manual backups only (files + database), stored locally in `wp-content/updraft/`, no remote storage, no report e-mail, keep 2. |
| Two Factor | 0.17.0 | Active; nobody is forced into 2FA (each user can turn it on in their profile). |
| Limit Login Attempts Reloaded | 3.4.11 | Local mode (no cloud app), default limits (4 tries → 20 min lockout, 4 lockouts → 24 h), lockouts logged only, no digest e-mails. |
| WP Super Cache | 3.1.5 | Simple mode (PHP serves the cached files; `php -S` has no mod_rewrite), pages live 1800 s, no cache for logged-in users or URLs with a query string (form results `?xdj_status=…`), cache cleared when content is edited (new private Inquiries do not clear it), `X-WP-Super-Cache` header + HTML comment for checking. Requests from the static export (`X-Static-Export: 1`) bypass the cache (`xdj-core/includes/wpsc-static-export.php`). |

Check that a page comes from the cache: load it twice, e.g.
`curl -s -D - -o /dev/null http://localhost:8883/contact/ | grep -i x-wp-super-cache` →
`X-WP-Super-Cache: Served supercache file from PHP`. Forms still work on cached pages: the nonce and the signed
time stamp in the cached HTML stay valid far longer than the 30-minute page lifetime
(`qa/tests/xe-dich-journal-cr02.spec.ts`).

## Security basics

- `DISALLOW_FILE_EDIT` is `true` (checked by `seed/setup.sh`); the administrator account does not use the name
  `admin`; public content is owned by fictional authors so no admin login appears in `/author/…` URLs, the REST
  users list or the sitemap.
- Every form has a nonce, honeypot, time trap, server-side validation and rate limits; output is escaped and
  input sanitized (PHPCS WordPress rules pass).
- Login limits (Limit Login Attempts Reloaded) and optional 2FA (Two Factor) are active (CR-02). On real hosting:
  turn on 2FA for the administrator, use a strong password, schedule off-site backups (see `handoff/RELEASE.md`).

## Editing content in wp-admin

Every visible text on the site can be changed in wp-admin, so no code edit is needed (QC-BACKEND fixes,
2026-12-05). Page sections are **custom blocks** (category "Xê Dịch Journal" in the block inserter): click a text
on the page in the editor and type, click an image to replace it, and use the block sidebar for options. The
editor loads the theme's stylesheet, so the canvas looks like the live site.

| What | Where in wp-admin |
| --- | --- |
| Home hero: "Featured" label, "Read the story" button text, photo (optional, replaces the story's featured image), high-priority loading | Pages → Home → block "Home hero (featured story)". The story shown is the newest sticky post, or else the newest post (Posts → Quick Edit → "Make this post sticky"). Its title and excerpt are edited in the story itself (the block links to it). |
| Home sections: titles, "All stories" link text and target, number of cards, "Explore all destinations" button | Pages → Home → blocks "Latest stories section" and "Destinations section". Sections can be moved, removed or placed on other pages. |
| "Trip at a glance" box in a story (title, each fact, note) | Inside the story: block "Trip info box". Each line is a "Trip fact" block: type the label and the value, "+" adds a line, the block toolbar removes or moves one. |
| Subscribe band (heading, text, background photo) and "Plan this trip" (eyebrow, heading, text, steps, small print) | **Shared sections**: the same text appears on every page that uses them, so it lives in Settings → Xê Dịch Journal → "Subscribe band" / "Plan this trip". The blocks show a "Shared" badge and a sidebar link to that settings section. `{destination}` and `{reply_time}` in the texts are filled in automatically. |
| Footer about text, demo notice, footer column headings ("Explore", "Project") | Settings → Xê Dịch Journal → "Footer". The links under each heading are menus (Appearance → Menus). |
| `/destinations/` heading, intro and meta description | Settings → Xê Dịch Journal → "Destinations page" |
| Form texts: thank-you messages (contact, quote, newsletter), reply times, contact topics, quote budgets and interests (one per line) | Settings → Xê Dịch Journal → "Forms". The forms themselves are blocks ("Contact form", "Trip quote form", "Newsletter form"). |
| SEO title (≤ 70 characters) and meta description (≤ 160) of a story, page or destination | "SEO" box under the editor of that item. Empty fields keep the automatic title and excerpt. |
| Logo | Appearance → Customize → Site Identity → Logo (shown 28 px high next to the site name in the header and footer; the drawn X mark is used when no logo is set). |
| Stories, destinations, About, Contact, menus | Posts, Destinations, Pages, Appearance → Menus (as before) |

- The demo notice ("Portfolio demo website – …") and the other required fields refuse an empty value; the old
  text is kept and a notice explains why.
- Inquiries store the label that was chosen, so renaming or removing a topic/budget/interest later does not
  change old Inquiries.
- Saving the settings or a page clears the WP Super Cache, so the change is visible at once.
- With another theme active, the section blocks fall back to plain link lists from `xdj-core` (no raw shortcode text).
- The old block patterns (and the two synced patterns, now drafts #117 and #118 in Appearance → Patterns) are no
  longer used; their files are kept in `xdj-core/patterns-archived/` for reference.

### Translating the site texts

The plugin and the child theme share the text domain `xdj`. Templates of every string are generated with WP-CLI
(paths in the files are relative):

- `bash scripts/wp.sh xe-dich-journal i18n make-pot sites/xe-dich-journal/wp-content/plugins/xdj-core sites/xe-dich-journal/wp-content/plugins/xdj-core/languages/xdj.pot --domain=xdj --exclude=patterns-archived,vendor,node_modules`
- `bash scripts/wp.sh xe-dich-journal i18n make-pot sites/xe-dich-journal/wp-content/themes/xdj-child sites/xe-dich-journal/wp-content/themes/xdj-child/languages/xdj.pot --domain=xdj`

To translate: open the `.pot` in Poedit (free), "Create new translation", pick the language, translate and save.
Poedit writes a `.po` and a `.mo` file. Name them `xdj-<locale>` (for example `xdj-vi.po` / `xdj-vi.mo`) and copy
them to `wp-content/languages/plugins/` for the plugin strings and `wp-content/languages/themes/` for the theme
strings, then choose the language in Settings → General → Site Language. The editor block strings
(JavaScript) need the JSON files made by `wp i18n make-json` from the same `.po`. Texts typed in wp-admin
(settings, blocks, posts) are content, not translations: change them in wp-admin.

## Theme switch check (data lives in the plugin)

With `twentytwentyfive` active: `bash scripts/wp.sh xe-dich-journal post list --post_type=destination --post_status=publish --format=count`
returns 6, and `/destinations/`, `/destinations/hanoi/`, `/region/northern-vietnam/` and the REST endpoint
`/wp-json/wp/v2/destination` still answer. Re-activate the site theme afterwards:
`bash scripts/wp.sh xe-dich-journal theme activate xdj-child`.

## Static copy (Vercel) – limits

The public copy is a static export of this WordPress site (`bash scripts/static-export.sh xe-dich-journal`, run
after review) in `static/xe-dich-journal/`. It reads the same, but anything that needs PHP does not work there:
the contact, newsletter and quote forms, search, the Inquiries admin and the WordPress admin. The Copy link and
Facebook share buttons, table of contents, menus and motion work (plain HTML/CSS/JS).

