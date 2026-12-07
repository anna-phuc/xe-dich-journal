import { test, expect, Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';
import { SITE } from '../helpers/sites';
import { wp, wpEval } from '../helpers/wp';

// Phạm vi lượt QC 2: T01–T08 + CR-01.1…CR-01.6. T09, T12, T13, T14 chưa làm (favicon = T14 → soft).
// Lưu ý: nhóm "FORMS" tạo dữ liệu test thật (bản ghi xdj_inquiry private + email .eml local), chạy ở desktop-1280 và
// phải chạy SAU spec CR-01 của Builder (cùng giới hạn 5 lần gửi hợp lệ / 10 phút / IP).

const MAIL_DIR = path.join(__dirname, '..', '..', 'runtime', 'mail', 'xe-dich-journal');
const mailFiles = () => (fs.existsSync(MAIL_DIR) ? fs.readdirSync(MAIL_DIR).filter((f) => f.endsWith('.eml')).sort() : []);
const readMail = (f: string) => fs.readFileSync(path.join(MAIL_DIR, f), 'utf8');
const inquiryCount = () => Number(wp('post list --post_type=xdj_inquiry --post_status=private --format=count'));

function wpJson<T = any>(php: string): T {
  const out = wpEval(php);
  return JSON.parse(out.slice(out.search(/[\[{]/)));
}

const posts: Array<{ url: string; slug: string; cats: string[]; words: number; tags: number; thumb: boolean; dest: number }> = (() => {
  // đọc 1 lần khi nạp spec (chỉ đọc)
  const out = wpEval(`
    $rows = array();
    foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
      $txt = trim( preg_replace( '/\\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $p->post_content ) ) ) );
      $rows[] = array(
        'url' => get_permalink( $p ), 'slug' => $p->post_name,
        'cats' => wp_list_pluck( get_the_category( $p->ID ), 'slug' ),
        'words' => str_word_count( $txt ), 'tags' => count( get_the_tags( $p->ID ) ?: array() ),
        'thumb' => (bool) get_post_thumbnail_id( $p->ID ), 'dest' => (int) get_post_meta( $p->ID, 'xdj_destination_id', true ),
      );
    }
    echo wp_json_encode( $rows );`);
  return JSON.parse(out.slice(out.indexOf('[')));
})();
const path_ = (u: string) => new URL(u).pathname;

// ───────────────────────────── T01–T04 ─────────────────────────────
test('T01 | WP core, theme, plugin (Antispam Bee tắt có chủ đích CR-01.4), permalink, tên site', async () => {
  expect(wp('core version')).toMatch(/^\d+\.\d+/);
  expect(wp('theme list --skip-update-check --status=active --field=name 2>/dev/null')).toContain('xdj-child');
  const active = wp('plugin list --skip-update-check --status=active --field=name 2>/dev/null');
  expect(active).toContain('xdj-core');
  expect(active).not.toContain('antispam-bee'); // CR-01.4: đã deactivate, KHÔNG xóa
  expect(wp('plugin list --skip-update-check --field=name 2>/dev/null')).toContain('antispam-bee'); // vẫn cài
  expect(wp('option get permalink_structure')).toBe('/%postname%/');
  expect(wp('option get timezone_string')).toBe('Asia/Ho_Chi_Minh');
  expect(wp('option get users_can_register')).toBe('0');
});

test('T02 | CPT destination, taxonomy region, meta', async () => {
  expect(wp('post-type list --field=name 2>/dev/null')).toContain('destination');
  expect(wp('taxonomy list --field=name 2>/dev/null')).toContain('region');
  expect(wp('eval "echo post_type_exists(\'destination\')?\'ok\':\'no\';"')).toBe('ok');
  expect(wp('term list region --field=name 2>/dev/null').split('\n').filter(Boolean).length).toBe(4);
});

test('T03 | home: 1 h1, 1 footer demo, cards; destinations 200; 404 + Back to home; search 200', async ({ request }) => {
  const home = await (await request.get('/')).text();
  expect((home.match(/<h1/g) || []).length).toBe(1);
  expect((home.match(/Portfolio demo website – not a real business/g) || []).length).toBe(1);
  expect((home.match(/class="xdj-card/g) || []).length).toBeGreaterThanOrEqual(6);
  expect((await request.get('/destinations/')).status()).toBe(200);
  const nf = await request.get('/khong-ton-tai/');
  expect(nf.status()).toBe(404);
  expect(await nf.text()).toContain('Back to home');
  expect((await request.get('/?s=test')).status()).toBe(200);
});

test('T04 | seed: 12 post (T05), 6 destination publish, 2 author, không bài của admin', async () => {
  expect(wp('post list --post_type=post --post_status=publish --format=count')).toBe('12');
  expect(wp('post list --post_type=destination --post_status=publish --format=count')).toBe('6');
  expect(wp('user list --role=author --format=count')).toBe('2');
  const n = wp('eval "echo count(get_posts(array(\'numberposts\'=>-1,\'post_status\'=>\'publish\',\'author__in\'=>get_users(array(\'role\'=>\'administrator\',\'fields\'=>\'ID\')))));"');
  expect(n).toBe('0');
});

// ───────────────────────────── T05 ─────────────────────────────
test('T05 | 12 bài; mỗi category ≥ 2 bài; 0 thiếu ảnh; 0 bài < 2 tag; 0 bài ngoài 300–800 từ; mỗi điểm đến ≥ 1 bài; phân bổ 3/3/2/2/2', async () => {
  expect(posts.length).toBe(12);
  const byCat: Record<string, number> = {};
  posts.forEach((p) => p.cats.forEach((c) => (byCat[c] = (byCat[c] || 0) + 1)));
  const named = Object.entries(byCat).filter(([c]) => c !== 'uncategorized');
  expect(named.length).toBe(5);
  for (const [c, n] of named) expect(n, `category ${c}`).toBeGreaterThanOrEqual(2);
  expect(Object.fromEntries(named)).toEqual({ 'northern-vietnam': 3, 'central-vietnam': 3, 'southern-vietnam': 2, 'beyond-vietnam': 2, 'travel-tips': 2 });
  expect(byCat['uncategorized'] || 0).toBe(0);
  expect(posts.filter((p) => !p.thumb).map((p) => p.slug), 'thiếu ảnh đại diện').toEqual([]);
  expect(posts.filter((p) => p.tags < 2).map((p) => p.slug), '< 2 tag').toEqual([]);
  expect(posts.filter((p) => p.words < 300 || p.words > 800).map((p) => `${p.slug}:${p.words}`), 'ngoài 300–800 từ').toEqual([]);
  const dests = wpJson<number[]>(`echo wp_json_encode( array_map( 'intval', get_posts( array( 'post_type' => 'destination', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) ) );`);
  expect(dests.length).toBe(6);
  for (const d of dests) expect(posts.filter((p) => p.dest === d).length, `destination ${d}`).toBeGreaterThanOrEqual(1);
});

test('T05 | mọi bài: excerpt (mô tả SEO), tác giả không phải admin, 1 sticky, ≥ 1 link nội bộ không chết', async ({ request }) => {
  const info = wpJson<{ noexc: string[]; sticky: number; lorem: number }>(`
    $no = array();
    foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) { if ( '' === trim( $p->post_excerpt ) ) { $no[] = $p->post_name; } }
    echo wp_json_encode( array( 'noexc' => $no, 'sticky' => count( get_option( 'sticky_posts' ) ), 'lorem' => (int) ( stripos( implode( ' ', wp_list_pluck( get_posts( array( 'post_type' => array( 'post', 'page', 'destination' ), 'numberposts' => -1 ) ), 'post_content' ) ), 'lorem ipsum' ) !== false ) ) );`);
  expect(info.noexc).toEqual([]);
  expect(info.sticky).toBe(1);
  expect(info.lorem).toBe(0);
  for (const p of posts) expect((await request.get(path_(p.url))).status(), p.url).toBe(200);
});

// ───────────────────────────── T06 ─────────────────────────────
test('T06 | JSON-LD parse được và đúng @type: Article + BreadcrumbList trên mọi bài', async ({ page }) => {
  for (const p of posts) {
    await page.goto(path_(p.url));
    const blocks = await page.$$eval('script[type="application/ld+json"]', (els) => els.map((e) => e.textContent || ''));
    expect(blocks.length, p.url).toBeGreaterThanOrEqual(2);
    const data = blocks.map((b) => JSON.parse(b)); // ném lỗi nếu không parse được
    const types = data.map((d) => d['@type']);
    expect(types, p.url).toContain('Article');
    expect(types, p.url).toContain('BreadcrumbList');
    const art = data.find((d) => d['@type'] === 'Article');
    expect(art['@context']).toBe('https://schema.org');
    for (const k of ['headline', 'datePublished', 'author', 'image', 'mainEntityOfPage']) expect(art[k], `${p.url} Article.${k}`).toBeTruthy();
    expect(art.author['@type']).toBe('Person');
    const bc = data.find((d) => d['@type'] === 'BreadcrumbList');
    expect(bc.itemListElement.length).toBeGreaterThanOrEqual(3);
    bc.itemListElement.forEach((it: any, i: number) => {
      expect(it['@type']).toBe('ListItem');
      expect(it.position).toBe(i + 1);
      expect(it.name).toBeTruthy();
    });
    expect(bc.itemListElement.at(-1).item).toBe(p.url);
  }
});

test('T06 | BreadcrumbList trên category, region, destination; mọi JSON-LD toàn site parse được', async ({ page }) => {
  const urls: string[] = require('../urls/xe-dich-journal.json');
  const need = ['/category/northern-vietnam/', '/region/northern-vietnam/', '/destinations/hanoi/', '/destinations/'];
  for (const u of [...new Set([...urls, ...need])]) {
    await page.goto(u);
    const blocks = await page.$$eval('script[type="application/ld+json"]', (els) => els.map((e) => e.textContent || ''));
    const data = blocks.map((b) => JSON.parse(b));
    if (need.includes(u)) expect(data.map((d) => d['@type']), u).toContain('BreadcrumbList');
  }
});

test('T06 | meta description: đúng 1 thẻ, không rỗng, ≤ 156 ký tự, OG/canonical cơ bản, noindex cho search', async ({ page }) => {
  const urls: string[] = require('../urls/xe-dich-journal.json');
  const bad: string[] = [];
  for (const u of [...urls, '/khong-ton-tai/']) {
    await page.goto(u, { waitUntil: 'domcontentloaded' });
    const md = await page.locator('meta[name="description"]').evaluateAll((els) => els.map((e) => e.getAttribute('content') || ''));
    if (md.length !== 1) bad.push(`desc=${md.length} ${u}`);
    else if (md[0].trim().length < 20 || md[0].length > 156) bad.push(`desc len=${md[0].length} ${u}`);
    const canon = await page.locator('link[rel="canonical"]').count();
    if (!u.startsWith('/?s=') && u !== '/khong-ton-tai/' && canon !== 1) bad.push(`canonical=${canon} ${u}`);
    if (u.startsWith('/?s=')) {
      expect(await page.locator('meta[name="robots"]').getAttribute('content')).toContain('noindex');
    }
  }
  expect(bad).toEqual([]);
  await page.goto(path_(posts[0].url));
  for (const p of ['og:title', 'og:description', 'og:url', 'og:image', 'og:type']) expect(await page.locator(`meta[property="${p}"]`).count(), p).toBe(1);
  expect(await page.locator('meta[property="og:type"]').getAttribute('content')).toBe('article');
});

test('T06/S3-AC4 | feed XML parse được, sitemap có destination (6, không có draft), không có user quản trị, không lộ inquiry; robots.txt', async ({ request }) => {
  const feed = await request.get('/feed/');
  expect(feed.status()).toBe(200);
  expect(feed.headers()['content-type']).toContain('xml');
  const fx = await feed.text();
  expect(fx).toMatch(/^<\?xml/);
  expect((fx.match(/<item>/g) || []).length).toBeGreaterThanOrEqual(10);
  expect(fx).not.toContain('comments/feed'); // CR-01.4: không còn comment feed
  const idx = await (await request.get('/wp-sitemap.xml')).text();
  expect(idx).toContain('wp-sitemap-posts-destination-1.xml');
  expect(idx).not.toContain('xdj_inquiry');
  const dest = await (await request.get('/wp-sitemap-posts-destination-1.xml')).text();
  const locs = [...dest.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => m[1]);
  expect(locs.length).toBe(6);
  expect(locs.every((l) => /\/destinations\/[a-z-]+\/$/.test(l))).toBe(true);
  const admin = wp('user list --role=administrator --fields=user_login,user_nicename --format=csv').split('\n').slice(1).filter(Boolean).map((l) => l.split(','));
  expect(admin.length).toBeGreaterThan(0);
  const users = await (await request.get('/wp-sitemap-users-1.xml')).text();
  for (const [login, nice] of admin) {
    expect(users, 'sitemap users chứa login admin').not.toContain(`/author/${login}/`);
    expect(users).not.toContain(`/author/${nice}/`);
    expect((await request.get(`/author/${nice}/`)).status(), 'trang tác giả của admin').toBe(404);
  }
  const rest = await (await request.get('/wp-json/wp/v2/users')).text();
  for (const [login] of admin) expect(rest).not.toContain(`"slug":"${login}"`);
  const robots = await request.get('/robots.txt');
  expect(robots.status()).toBe(200);
  expect(await robots.text()).toContain('Sitemap:');
  expect((await request.get('/wp-sitemap-posts-xdj_inquiry-1.xml')).status()).toBe(404);
});

// ───────────────────────────── T07 ─────────────────────────────
test('T07 | mọi bài có "min read" đúng 200 từ/phút; TOC: số link = số H2/H3 trong nội dung, mọi href trỏ tới id có thật; bài < 3 heading không có TOC', async ({ page }) => {
  const info: string[] = [];
  let withToc = 0;
  let without = 0;
  for (const p of posts) {
    await page.goto(path_(p.url));
    const min = (await page.locator('text=/\\d+ min read/').first().innerText()).match(/(\d+) min read/)![1];
    expect(Number(min), `${p.slug} min read`).toBe(Math.max(1, Math.ceil(p.words / 200)));
    const heads = await page.$$eval('.xdj-prose h2, .xdj-prose h3', (els) => els.filter((e) => !e.closest('nav.xdj-toc')).map((e) => ({ id: e.id, text: (e.textContent || '').trim(), tag: e.tagName })));
    const toc = page.locator('nav.xdj-toc');
    if (heads.length >= 3) {
      withToc++;
      await expect(toc, p.slug).toHaveCount(1);
      await expect(toc).toHaveAttribute('aria-label', /.+/);
      const hrefs = await toc.locator('a').evaluateAll((as) => as.map((a) => a.getAttribute('href') || ''));
      expect(hrefs.length, `${p.slug} số link TOC`).toBe(heads.length);
      expect(heads.every((h) => h.id), `${p.slug} heading thiếu id`).toBe(true);
      expect(new Set(heads.map((h) => h.id)).size, `${p.slug} id trùng`).toBe(heads.length);
      expect(hrefs, p.slug).toEqual(heads.map((h) => '#' + h.id));
      info.push(`${p.slug}: ${heads.length} heading = ${hrefs.length} link`);
    } else {
      without++;
      await expect(toc, p.slug).toHaveCount(0);
      info.push(`${p.slug}: ${heads.length} heading, không TOC`);
    }
  }
  console.log('T07:\n' + info.join('\n'));
  expect(withToc).toBeGreaterThanOrEqual(1);
  expect(without).toBeGreaterThanOrEqual(1);
});

test('T07 | TOC dùng được bằng bàn phím: summary nhận focus, Enter đóng/mở, Tab tới link, Enter nhảy tới heading', async ({ page }, info) => {
  test.skip(info.project.name !== 'desktop-1280', 'bàn phím: desktop');
  await page.goto('/three-days-in-hanoi/');
  const summary = page.locator('nav.xdj-toc summary');
  await summary.focus();
  await expect(summary).toBeFocused();
  const open = () => page.locator('nav.xdj-toc details').evaluate((d: HTMLDetailsElement) => d.open);
  expect(await open()).toBe(true);
  await page.keyboard.press('Enter');
  expect(await open()).toBe(false);
  await page.keyboard.press('Enter');
  expect(await open()).toBe(true);
  await page.keyboard.press('Tab');
  await expect(page.locator('nav.xdj-toc a').first()).toBeFocused();
  await page.keyboard.press('Enter');
  await expect(page).toHaveURL(/#day-one-the-old-quarter-on-foot$/);
});

// ───────────────────────────── T08 ─────────────────────────────
test('T08 | bài liên quan: 1–3 thẻ, không chứa chính nó, cùng chuyên mục, không trùng nhau (cả 12 bài)', async ({ page }) => {
  for (const p of posts) {
    await page.goto(path_(p.url));
    const hrefs = await page.$$eval('.xdj-related .xdj-card .xdj-card__title a', (as) => as.map((a) => (a as HTMLAnchorElement).href));
    expect(hrefs.length, `${p.slug} related`).toBeGreaterThanOrEqual(1);
    expect(hrefs.length).toBeLessThanOrEqual(3);
    expect(hrefs, `${p.slug} chứa chính nó`).not.toContain(p.url);
    expect(new Set(hrefs).size).toBe(hrefs.length);
    for (const h of hrefs) {
      const other = posts.find((o) => o.url === h);
      expect(other, `${h} là bài post publish`).toBeTruthy();
      expect(other!.cats.some((c) => p.cats.includes(c)), `${p.slug} → ${other!.slug} cùng chuyên mục`).toBe(true);
    }
  }
});

test('T08 | điểm đến liên quan trên bài có xdj_destination_id; trang điểm đến có ≥ 1 bài liên quan đúng điểm đến', async ({ page }) => {
  const dests = wpJson<Array<{ id: number; slug: string }>>(`echo wp_json_encode( array_map( function ( $d ) { return array( 'id' => $d->ID, 'slug' => $d->post_name ); }, get_posts( array( 'post_type' => 'destination', 'post_status' => 'publish', 'numberposts' => -1 ) ) ) );`);
  for (const p of posts.filter((x) => x.dest)) {
    await page.goto(path_(p.url));
    const d = dests.find((x) => x.id === p.dest)!;
    expect(await page.locator(`a[href$="/destinations/${d.slug}/"]`).count(), `${p.slug} → link điểm đến`).toBeGreaterThanOrEqual(1);
  }
  for (const d of dests) {
    await page.goto(`/destinations/${d.slug}/`);
    const hrefs = await page.$$eval('.xdj-related .xdj-card .xdj-card__title a', (as) => as.map((a) => (a as HTMLAnchorElement).href));
    expect(hrefs.length, `${d.slug} related`).toBeGreaterThanOrEqual(1);
    const linked = posts.filter((x) => x.dest === d.id).map((x) => x.url);
    for (const h of hrefs) expect(linked, `${d.slug}: ${h}`).toContain(h);
  }
});

// ───────────────────────────── chung ─────────────────────────────
test('C-05 | permalink, sitemap, robots, feed', async ({ request }) => {
  expect((await request.get('/wp-sitemap.xml')).status()).toBe(200);
  expect((await request.get('/robots.txt')).status()).toBe(200);
  expect((await request.get('/feed/')).headers()['content-type']).toContain('xml');
});

test('C-10 | 404 thiết kế riêng, privacy 200, favicon (T14 – chưa tới, soft)', async ({ page, request }) => {
  expect((await request.get('/privacy-policy/')).status()).toBe(200);
  await page.goto('/');
  const icon = await page.locator('link[rel~="icon"]').count();
  expect.soft(icon, 'C-10 link[rel~=icon] (T14 – chưa tới)').toBeGreaterThan(0);
});

test('C-05 | đúng 1 h1, 1 title và 1 meta description trên mọi URL (cả 12 bài)', async ({ page }) => {
  const urls: string[] = require('../urls/xe-dich-journal.json');
  const bad: string[] = [];
  for (const u of [...urls, '/khong-ton-tai/']) {
    await page.goto(u, { waitUntil: 'domcontentloaded' });
    const h1 = await page.locator('h1').count();
    const md = await page.locator('meta[name="description"]').count();
    const title = (await page.title()).trim();
    if (h1 !== 1) bad.push(`h1=${h1} ${u}`);
    if (md !== 1) bad.push(`meta desc=${md} ${u}`);
    if (!title) bad.push(`title rỗng ${u}`);
  }
  expect(bad).toEqual([]);
});

test('C-04 | axe 0 serious/critical: home, contact, 1 bài, /destinations/, /destinations/hanoi/ (có form), 404; chữ >= 16px, không tràn ngang', async ({ page }, testInfo) => {
  const scan = async (u: string) => {
    await page.goto(u);
    const h = await page.evaluate(() => document.documentElement.scrollHeight);
    for (let y = 0; y <= h; y += 400) {
      await page.evaluate((yy) => window.scrollTo(0, yy), y);
      await page.waitForTimeout(40); // cho IntersectionObserver reveal chạy xong trước khi axe đọc màu
    }
    await page.waitForFunction(() => Array.from(document.querySelectorAll('.xdj-reveal')).every((e) => getComputedStyle(e).opacity === '1'));
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    expect(overflow, `${u} tràn ngang`).toBeLessThanOrEqual(1);
    await page.screenshot({ path: `artifacts/${SITE}/${testInfo.project.name}/${u.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '') || 'home'}.png`, fullPage: true });
    if (testInfo.project.name === 'desktop-1280') {
      const axe = await new AxeBuilder({ page }).analyze();
      const bad = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).slice(0, 3).join(', ')}`);
      expect(bad, `axe ${u}`).toEqual([]);
    }
  };
  for (const u of ['/', '/contact/', '/three-days-in-hanoi/', '/destinations/', '/destinations/hanoi/', '/khong-ton-tai/']) await scan(u);
});

test('C-01 | chữ >= 16px trên mobile ở home, bài, contact, destination', async ({ page }, testInfo) => {
  test.skip(testInfo.project.name !== 'mobile-375', 'chỉ mobile');
  const res: Record<string, string[]> = {};
  for (const u of ['/', '/three-days-in-hanoi/', '/contact/', '/destinations/', '/destinations/hanoi/', '/category/northern-vietnam/', '/khong-ton-tai/']) {
    await page.goto(u);
    res[u] = await page.evaluate(() => {
      const out: string[] = [];
      document.querySelectorAll('body *').forEach((el) => {
        const cs = getComputedStyle(el);
        if (cs.display === 'none' || cs.visibility === 'hidden') return;
        const r = (el as HTMLElement).getBoundingClientRect();
        if (!r.width || !r.height) return;
        if ((el as HTMLElement).closest('.screen-reader-text, .xdj-hp')) return;
        const hasText = Array.from(el.childNodes).some((n) => n.nodeType === 3 && (n.textContent || '').trim());
        if (hasText && parseFloat(cs.fontSize) < 16) out.push(`${el.tagName}.${(el as HTMLElement).className} ${cs.fontSize} "${(el.textContent || '').trim().slice(0, 30)}"`);
      });
      return out.slice(0, 8);
    });
  }
  console.log('C-01 small fonts: ' + JSON.stringify(res));
  expect(Object.values(res).flat(), 'chữ < 16px mobile').toEqual([]);
});

test('C-08 | không chữ tiếng Việt có dấu trên trang công khai (trừ Xê Dịch)', async ({ page }) => {
  const urls: string[] = require('../urls/xe-dich-journal.json');
  const hits: string[] = [];
  for (const u of urls) {
    await page.goto(u, { waitUntil: 'domcontentloaded' });
    const t = (await page.locator('body').innerText()).replace(/Xê Dịch/gi, '');
    const m = t.match(/[ăâđêôơưạảấầẩẫậắằẳẵặẹẻẽếềểễệỉịọỏốồổỗộớờởỡợụủứừửữựỳỵỷỹ]/i);
    if (m) hits.push(`${u}: ${m[0]}`);
  }
  expect(hits).toEqual([]);
});

// ───────────────────────────── CR-01.4 ─────────────────────────────
test('CR-01.4 | không bình luận ở mọi bài/trang/điểm đến/feed; default_comment_status = closed; POST bình luận bị từ chối', async ({ request }) => {
  const re = /leave a (comment|reply)|id="respond"|comment-form|comments-area|id="comments"/i;
  for (const p of posts) expect((await (await request.get(path_(p.url))).text()).match(re), p.url).toBeNull();
  for (const u of ['/', '/about/', '/contact/', '/destinations/hanoi/', '/destinations/']) expect((await (await request.get(u)).text()).match(re), u).toBeNull();
  expect(wp('option get default_comment_status')).toBe('closed');
  expect(wp('option get default_ping_status')).toBe('closed');
  // Đếm bình luận chờ duyệt trước/sau khi cố gửi bình luận trực tiếp bằng POST
  const before = wp('comment list --format=count');
  const id = wp('post list --post_type=post --name=three-days-in-hanoi --field=ID');
  const res = await request.post('/wp-comments-post.php', { form: { comment_post_ID: id, author: 'QC', email: 'qc@example.com', comment: 'Direct POST should be refused', comment_parent: '0' }, failOnStatusCode: false });
  expect(res.status()).not.toBe(200);
  expect(wp('comment list --format=count')).toBe(before);
  const feed = await request.get('/comments/feed/', { failOnStatusCode: false });
  expect(await feed.text()).not.toContain('<comments>'); // không phát bình luận cũ
});

// ───────────────────────────── CR-01.5 / CR-01.2 layout ─────────────────────────────
test('CR-01.5 | hero cân đối: ≥1280 ảnh cao ≥ 90% khối chữ, rộng ≥ 45% wrap; < 1024 ảnh trên chữ, 4:3; srcset/sizes, fetchpriority, không lazy', async ({ page }, info) => {
  await page.goto('/');
  const img = page.locator('.xdj-featured__thumb img');
  await expect(img).toHaveAttribute('fetchpriority', 'high');
  expect(await img.getAttribute('loading')).toBeNull();
  expect(await img.getAttribute('srcset')).toBeTruthy();
  expect(await img.getAttribute('sizes')).toMatch(/50vw/);
  expect(Number(await img.getAttribute('width'))).toBeGreaterThan(0);
  expect(Number(await img.getAttribute('height'))).toBeGreaterThan(0);
  await expect.poll(() => img.evaluate((i: HTMLImageElement) => i.complete && i.naturalWidth > 0)).toBe(true);
  const m = await page.evaluate(() => {
    const t = document.querySelector('.xdj-featured > div')!.getBoundingClientRect();
    const i = document.querySelector('.xdj-featured__thumb')!.getBoundingClientRect();
    const w = document.querySelector('.xdj-featured')!.closest('.xdj-wrap')!.getBoundingClientRect();
    return { th: t.height, ih: i.height, iw: i.width, ww: w.width, it: i.top, tt: t.top };
  });
  if (['desktop-1280', 'wide-1920'].includes(info.project.name)) {
    expect(m.ih / m.th).toBeGreaterThanOrEqual(0.9);
    expect(m.iw / m.ww).toBeGreaterThanOrEqual(0.45);
  } else {
    expect(m.it).toBeLessThan(m.tt);
    expect(Math.abs(m.iw / m.ih - 4 / 3)).toBeLessThan(0.02);
  }
});

test('CR-01.2 | Subscribe: input và nút cùng hàng (y lệch ≤ 2px), cùng cao ≥ 48px; focus không làm lệch; 360px cũng 1 hàng', async ({ page }) => {
  const check = async () => {
    await page.goto('/');
    const input = page.locator('#xdj-sub-email');
    const button = page.locator('#xdj-subscribe-form button[type="submit"]');
    await input.scrollIntoViewIfNeeded();
    await expect(button).toBeVisible();
    const a = (await input.boundingBox())!;
    const b = (await button.boundingBox())!;
    expect(Math.abs(a.y - b.y)).toBeLessThanOrEqual(2);
    expect(Math.abs(a.height - b.height)).toBeLessThanOrEqual(2);
    expect(a.height).toBeGreaterThanOrEqual(48);
    expect(b.height).toBeGreaterThanOrEqual(48);
    await input.focus();
    const a2 = (await input.boundingBox())!;
    const b2 = (await button.boundingBox())!;
    expect(Math.abs(a2.y - b2.y)).toBeLessThanOrEqual(2);
    expect(Math.abs(a2.height - b2.height)).toBeLessThanOrEqual(2);
    const label = (await page.locator('label[for="xdj-sub-email"]').boundingBox())!;
    expect(label.y + label.height).toBeLessThanOrEqual(a.y + 1);
    expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
  };
  await check();
  await page.setViewportSize({ width: 360, height: 800 });
  await check();
  await expect(page.locator('#xdj-subscribe')).toContainText("We'll only use your email to send the newsletter.");
  await expect(page.locator('#xdj-subscribe')).not.toContainText('Demo form');
});

// ───────────────────────────── CR-01.6 hiển thị ─────────────────────────────
test('CR-01.6 | mọi điểm đến publish có form#xdj-quote-form trong #quote (sau nội dung, trước bài liên quan); /destinations/ và /region/* có nút Get a quote, không lồng <a>', async ({ page }) => {
  const slugs = wp('post list --post_type=destination --post_status=publish --field=post_name').split('\n').filter(Boolean);
  expect(slugs.length).toBe(6);
  for (const s of slugs) {
    await page.goto(`/destinations/${s}/`);
    await expect(page.locator('form#xdj-quote-form')).toHaveCount(1);
    await expect(page.locator('#quote form#xdj-quote-form')).toHaveCount(1);
    await expect(page.locator('#quote h2')).toContainText(/quote/i);
    const order = await page.evaluate(() => {
      const q = document.querySelector('#quote')!;
      const r = document.querySelector('.xdj-related');
      return r ? !!(q.compareDocumentPosition(r) & Node.DOCUMENT_POSITION_FOLLOWING) : true;
    });
    expect(order, `${s}: #quote trước .xdj-related`).toBe(true);
    // label hiển thị cho mọi trường (không chỉ placeholder)
    const unlabeled = await page.$$eval('#xdj-quote-form input:not([type=hidden]):not(.xdj-hp input), #xdj-quote-form select, #xdj-quote-form textarea', (els) =>
      els.filter((e) => !(e.closest('.xdj-hp')) && !document.querySelector(`label[for="${e.id}"]`)).map((e) => e.id || (e as HTMLInputElement).name));
    expect(unlabeled, `${s} trường thiếu label`).toEqual([]);
  }
  for (const u of ['/destinations/', '/region/northern-vietnam/', '/region/central-vietnam/', '/region/southern-vietnam/']) {
    await page.goto(u);
    const cards = await page.locator('.xdj-card--destination, article.xdj-card:has(.xdj-card__quote)').count();
    const buttons = page.locator('.xdj-card__quote');
    expect(await buttons.count(), u).toBe(cards);
    await expect(buttons.first()).toHaveAttribute('href', /\/destinations\/[^/]+\/#quote$/);
    expect(await page.locator('a a').count(), `${u} <a> lồng <a>`).toBe(0);
  }
  await page.goto('/destinations/');
  await expect(page.locator('.xdj-card__quote')).toHaveCount(6);
});

// ───────────────────────────── CR-01.3 chuyển động ─────────────────────────────
test('CR-01.3 | reducedMotion=reduce: mọi .xdj-reveal opacity 1, parallax không dịch, hover không zoom, cuộn không mượt (mọi URL)', async ({ browser }) => {
  const ctx = await browser.newContext({ reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  const urls: string[] = require('../urls/xe-dich-journal.json');
  for (const u of urls) {
    await page.goto(u);
    const hidden = await page.$$eval('.xdj-reveal', (els) => els.filter((e) => getComputedStyle(e).opacity !== '1' || getComputedStyle(e).visibility === 'hidden').length);
    expect(hidden, u).toBe(0);
  }
  await page.goto('/destinations/hanoi/');
  await page.evaluate(() => window.scrollTo(0, 400));
  await page.waitForFunction(() => window.scrollY >= 390);
  const tf = await page.$$eval('.xdj-parallax-bg', (els) => els.map((e) => getComputedStyle(e).transform));
  for (const t of tf) expect(['none', 'matrix(1, 0, 0, 1, 0, 0)']).toContain(t);
  await page.goto('/destinations/');
  const card = page.locator('.xdj-card').first();
  await card.scrollIntoViewIfNeeded();
  await card.hover();
  const imgTf = await card.locator('img').first().evaluate((i) => getComputedStyle(i).transform);
  expect(['none', 'matrix(1, 0, 0, 1, 0, 0)']).toContain(imgTf);
  // Back to top: nhảy thẳng (không smooth) khi giảm chuyển động
  await page.goto('/three-days-in-hanoi/');
  await page.evaluate(() => window.scrollTo(0, 1500));
  const btn = page.getByRole('button', { name: 'Back to top' });
  await expect(btn).toBeVisible();
  await btn.click();
  const y = await page.evaluate(() => window.scrollY);
  expect(y).toBe(0);
  await ctx.close();
});

test('CR-01.3 | không có JS: mọi .xdj-reveal vẫn hiển thị; nút Back to top không hiện (hidden)', async ({ browser }) => {
  const ctx = await browser.newContext({ javaScriptEnabled: false });
  const page = await ctx.newPage();
  for (const u of ['/', '/destinations/', '/destinations/hanoi/', '/three-days-in-hanoi/']) {
    await page.goto(u);
    const hidden = await page.$$eval('.xdj-reveal', (els) => els.filter((e) => getComputedStyle(e).opacity !== '1').length);
    expect(hidden, u).toBe(0);
    await expect(page.locator('.xdj-top')).toBeHidden();
  }
  await ctx.close();
});

test('CR-01.3 | reveal: hero/LCP không .xdj-reveal; phần tử dưới màn hình ẩn lúc đầu rồi hiện sau cuộn; class xdj-js do JS thêm', async ({ page }) => {
  await page.goto('/');
  expect(await page.locator('.xdj-featured .xdj-reveal, .xdj-featured.xdj-reveal, .xdj-featured__thumb.xdj-reveal').count()).toBe(0);
  await expect(page.locator('html')).toHaveClass(/xdj-js/);
  const total = await page.locator('.xdj-reveal').count();
  expect(total).toBeGreaterThan(5);
  const h = await page.evaluate(() => document.documentElement.scrollHeight);
  for (let y = 0; y <= h; y += 300) {
    await page.evaluate((yy) => window.scrollTo(0, yy), y);
    await page.waitForTimeout(50);
  }
  await page.waitForFunction(() => Array.from(document.querySelectorAll('.xdj-reveal')).every((e) => getComputedStyle(e).opacity === '1'), null, { timeout: 8000 });
});

test('CR-01.3 | Back to top: ẩn ở đầu trang và ≤ 600px, hiện sau khi cuộn (1200px), bấm → scrollY=0 và focus về #main, 48×48 trong viewport', async ({ page }) => {
  await page.goto('/three-days-in-hanoi/');
  const btn = page.getByRole('button', { name: 'Back to top' });
  await expect(btn).toBeHidden();
  await page.evaluate(() => window.scrollTo(0, 400));
  await expect(btn).toBeHidden();
  await page.evaluate(() => window.scrollTo(0, 1200));
  await expect(btn).toBeVisible();
  const box = (await btn.boundingBox())!;
  const vp = page.viewportSize()!;
  expect(box.width).toBeGreaterThanOrEqual(44);
  expect(box.height).toBeGreaterThanOrEqual(44);
  expect(box.x + box.width).toBeLessThanOrEqual(vp.width);
  expect(box.y + box.height).toBeLessThanOrEqual(vp.height);
  await btn.click();
  await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
  expect(await page.evaluate(() => document.activeElement?.id)).toBe('main');
  await expect(btn).toBeHidden();
});

test('CR-01.3 | không tràn ngang sau khi cuộn hết trang (reveal/parallax): home, contact, bài, destinations, hanoi', async ({ page }) => {
  for (const u of ['/', '/contact/', '/three-days-in-hanoi/', '/destinations/', '/destinations/hanoi/']) {
    await page.goto(u);
    const h = await page.evaluate(() => document.documentElement.scrollHeight);
    let worst = 0;
    for (let y = 0; y <= h; y += 350) {
      await page.evaluate((yy) => window.scrollTo(0, yy), y);
      worst = Math.max(worst, await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth));
    }
    expect(worst, `${u} @${page.viewportSize()!.width}`).toBeLessThanOrEqual(1);
  }
});

test('CR-01.3 | hover/focus thẻ: ảnh zoom khi hover (chuyển động bình thường); focus-within cũng nâng thẻ', async ({ page }, info) => {
  test.skip(info.project.name !== 'desktop-1280', 'hover: desktop');
  await page.goto('/destinations/');
  const card = page.locator('article.xdj-card').first();
  await card.scrollIntoViewIfNeeded();
  const img = card.locator('img').first();
  const before = await img.evaluate((i) => getComputedStyle(i).transform);
  await card.hover();
  expect(before === 'none' || Number(before.match(/matrix\(([\d.]+)/)![1]) < 1.01).toBe(true);
  // chờ hết transition 400ms rồi đo: zoom ≈ 1.05
  await expect.poll(() => img.evaluate((i) => { const m = getComputedStyle(i).transform.match(/matrix\(([\d.]+)/); return m ? Number(m[1]) : 1; })).toBeGreaterThan(1.03);
  // bàn phím: Tab tới link của thẻ → thẻ nhận hiệu ứng
  await page.mouse.move(0, 0);
  await card.locator('a').first().focus();
  await page.keyboard.press('Tab');
  await page.keyboard.press('Shift+Tab');
  await expect.poll(() => card.evaluate((c) => getComputedStyle(c).transform !== 'none' || getComputedStyle(c).boxShadow !== 'none')).toBe(true);
});

test('CR-01.3/C-04 | bàn phím: Tab tới form liên hệ và Subscribe; focus nhìn thấy (outline hoặc shadow ≥ 2px)', async ({ page }, info) => {
  test.skip(info.project.name !== 'desktop-1280', 'bàn phím: desktop');
  const focusVisible = (p: Page) => p.evaluate(() => {
    const el = document.activeElement as HTMLElement;
    const cs = getComputedStyle(el);
    const outline = cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) >= 2;
    const shadow = cs.boxShadow !== 'none';
    const wrapper = el.closest('.xdj-subform__row');
    const wcs = wrapper ? getComputedStyle(wrapper) : null;
    return { tag: el.tagName, id: el.id, ok: outline || shadow || (!!wcs && (wcs.boxShadow !== 'none' || wcs.outlineStyle !== 'none')) };
  });
  await page.goto('/contact/');
  let reached = false;
  for (let i = 0; i < 60; i++) {
    await page.keyboard.press('Tab');
    if (await page.evaluate(() => !!document.activeElement?.closest('#xdj-contact-form') && document.activeElement?.id !== 'xdj-contact-website')) { reached = true; break; }
  }
  expect(reached, 'Tab tới form liên hệ').toBe(true);
  const f = await focusVisible(page);
  expect(f.id).toBe('xdj-contact-name');
  expect(f.ok, 'focus thấy rõ ở Name').toBe(true);
  // đi qua toàn bộ trường: không bao giờ dừng ở honeypot
  const seen: string[] = [];
  for (let i = 0; i < 9; i++) {
    await page.keyboard.press('Tab');
    seen.push(await page.evaluate(() => document.activeElement?.id || document.activeElement?.tagName || ''));
  }
  expect(seen.join(',')).not.toContain('website');
  // Subscribe ở trang chủ
  await page.goto('/');
  await page.locator('#xdj-sub-email').scrollIntoViewIfNeeded();
  await page.locator('#xdj-sub-email').focus();
  expect((await focusVisible(page)).ok, 'focus thấy rõ ở Subscribe input').toBe(true);
  await page.keyboard.press('Tab');
  expect((await focusVisible(page)).ok, 'focus thấy rõ ở nút Subscribe').toBe(true);
});

// ───────────────────────────── FORMS (tạo dữ liệu test; desktop-1280, tuần tự) ─────────────────────────────
test.describe('FORMS CR-01.1/.2/.6 ca biên', () => {
  test.describe.configure({ mode: 'serial' });
  test.beforeEach(({}, info) => {
    test.skip(info.project.name !== 'desktop-1280', 'gửi form: chỉ desktop-1280');
    test.setTimeout(180_000);
  });

  const trap = (page: Page) => page.waitForTimeout(3500); // bẫy thời gian 3 giây ở server: bắt buộc chờ
  const longMsg = 'A perfectly reasonable question about the night train from Hanoi to Lao Cai.';
  const future = (d: number) => new Date(Date.now() + d * 86400_000).toISOString().slice(0, 10);

  const noLimits = (page: Page) => page.evaluate(() => document.querySelectorAll('form [maxlength]').forEach((e) => e.removeAttribute('maxlength'))); // vượt giới hạn phía client để kiểm server
  async function fillContact(page: Page, v: { name?: string; email?: string; message?: string; consent?: boolean; topic?: string }) {
    await noLimits(page);
    if (v.name !== undefined) await page.fill('#xdj-contact-name', v.name);
    if (v.email !== undefined) await page.fill('#xdj-contact-email', v.email);
    if (v.topic) await page.selectOption('#xdj-contact-topic', v.topic);
    if (v.message !== undefined) await page.fill('#xdj-contact-message', v.message);
    if (v.consent) await page.check('#xdj-contact-consent');
  }
  async function submitContact(page: Page, v: Parameters<typeof fillContact>[1]) {
    await page.goto('/contact/');
    await trap(page);
    await fillContact(page, v);
    await page.click('#xdj-contact-form button[type="submit"]');
    await page.waitForURL(/xdj_status=/);
  }
  async function fillQuote(page: Page, o: Record<string, string | boolean> = {}) {
    const v = { name: 'Quinn Tester', email: 'quinn.tester@example.com', phone: '', start: future(40), days: '4', adults: '2', children: '0', notes: '', consent: true, ...o } as any;
    await noLimits(page);
    await page.fill('#xdj-quote-name', v.name);
    await page.fill('#xdj-quote-email', v.email);
    await page.fill('#xdj-quote-phone', v.phone);
    await page.fill('#xdj-quote-start-date', v.start);
    await page.fill('#xdj-quote-days', v.days);
    await page.fill('#xdj-quote-adults', v.adults);
    await page.fill('#xdj-quote-children', v.children);
    await page.fill('#xdj-quote-notes', v.notes);
    if (v.consent) await page.check('#xdj-quote-consent');
  }
  async function submitQuote(page: Page, o: Record<string, string | boolean> = {}, hook?: () => Promise<void>) {
    await page.goto('/destinations/hanoi/');
    await trap(page);
    await fillQuote(page, o);
    if (hook) await hook();
    await page.click('#xdj-quote-form button[type="submit"]');
    await page.waitForURL(/xdj_status=/);
  }

  test('CR-01.1-QC | contact: honeypot đúng thuộc tính a11y; honeypot điền → không bản ghi, không email; quá nhanh; email/độ dài/consent sai → lỗi tiếng Anh, giữ giá trị, không bản ghi', async ({ page }) => {
    await page.goto('/contact/');
    const hp = page.locator('#xdj-contact-form .xdj-hp');
    await expect(hp).toHaveAttribute('aria-hidden', 'true');
    await expect(hp.locator('input')).toHaveAttribute('tabindex', '-1');
    const before = inquiryCount();
    const mails = mailFiles().length;

    // honeypot
    await trap(page);
    await fillContact(page, { name: 'Honey Bot', email: 'honey@example.com', message: longMsg, consent: true });
    await page.evaluate(() => { (document.querySelector('#xdj-contact-form [name="xdj_website"]') as HTMLInputElement).value = 'http://bot.example'; });
    await page.click('#xdj-contact-form button[type="submit"]');
    await page.waitForURL(/xdj_status=/);
    expect(inquiryCount(), 'honeypot không tạo bản ghi').toBe(before);
    expect(mailFiles().length, 'honeypot không gửi mail').toBe(mails);

    // quá nhanh
    await page.goto('/contact/');
    await fillContact(page, { name: 'Speedy', email: 'speedy@example.com', message: longMsg, consent: true });
    await page.click('#xdj-contact-form button[type="submit"]');
    // Anti-bot hardening 2026-12-07 (BOT-05): "too fast" is now a silent block (generic thank-you, no record, no mail),
    // so the old "That was quick" message and the kept-values expectation no longer apply.
    await page.waitForURL(/xdj_status=sent/);
    await expect(page.locator('#xdj-contact-status')).toContainText('Thank you');
    expect(inquiryCount(), 'quá nhanh: không bản ghi (chặn im lặng)').toBe(before);
    expect(mailFiles().length, 'quá nhanh: không email').toBe(mails);

    // email sai nhiều dạng + giữ giá trị
    for (const bad of ['plainaddress', 'a@b', 'two@@example.com', 'sp ace@example.com', 'a@b.com\r\nBcc: x@y.com'.replace(/\r\n/g, ' ')]) {
      await submitContact(page, { name: 'Valid Name', email: bad, message: longMsg, consent: true });
      await expect(page.locator('#xdj-contact-email-err'), bad).toContainText('valid email');
      await expect(page.locator('#xdj-contact-email')).toHaveValue(bad);
      await expect(page.locator('#xdj-contact-email')).toHaveAttribute('aria-invalid', 'true');
    }
    // độ dài + consent
    await submitContact(page, { name: 'A', email: 'ok@example.com', message: 'x'.repeat(19), consent: false });
    await expect(page.locator('#xdj-contact-name-err')).toContainText('between 2 and 80');
    await expect(page.locator('#xdj-contact-message-err')).toContainText('at least 20');
    await expect(page.locator('#xdj-contact-consent-err')).toContainText('privacy policy');
    await submitContact(page, { name: 'N'.repeat(81), email: 'ok@example.com', message: 'y'.repeat(2001), consent: true });
    await expect(page.locator('#xdj-contact-name-err')).toContainText('between 2 and 80');
    await expect(page.locator('#xdj-contact-message-err')).toContainText('too long');
    expect(await page.locator('.xdj-field__err').allInnerTexts()).not.toEqual([]);
    expect((await page.locator('body').innerText()).replace(/Xê Dịch/gi, '')).not.toMatch(/[ăâđêôơư]/i); // lỗi đúng ngôn ngữ
    expect(inquiryCount(), 'lỗi không tạo bản ghi').toBe(before);
    expect(mailFiles().length).toBe(mails);
  });

  test('CR-01.1-QC | XSS/CRLF (contact, gửi trực tiếp POST): thẻ bị loại, không header injection, subject 1 dòng, bản ghi + email + meta box không có <script>/<img>', async ({ page }) => {
    await page.goto('/contact/');
    const f = async (n: string) => await page.locator(`#xdj-contact-form [name="${n}"]`).inputValue();
    await trap(page);
    const before = inquiryCount();
    const mailsBefore = mailFiles();
    const evilName = 'Eve<script>alert(1)</script> "Q" & Co\r\nBcc: evil@example.org';
    const evilMsg = 'Hello <img src=x onerror=alert(1)> and <b>bold</b> and <script>document.title=1</script> plus enough text.';
    const res = await page.request.post('/wp-admin/admin-post.php', {
      form: { action: await f('action'), _xdj_nonce: await f('_xdj_nonce'), xdj_return: await f('xdj_return'), xdj_ts: await f('xdj_ts'), xdj_website: '', name: evilName, email: 'eve@example.com', topic: 'general', message: evilMsg, consent: '1' },
    });
    expect(res.url()).toMatch(/xdj_status=sent/);
    expect(inquiryCount()).toBe(before + 1);
    const id = wp('post list --post_type=xdj_inquiry --post_status=private --orderby=ID --order=DESC --field=ID --posts_per_page=1');
    const title = wp(`post get ${id} --field=post_title`);
    const meta = wp(`post meta list ${id} --format=json`);
    expect(title).not.toMatch(/<script|<img|<b>/i);
    expect(meta).not.toMatch(/<script|<img|<b>|onerror=\w*>/i);
    expect(meta).not.toMatch(/\\r|\\n.*Bcc/); // không còn CRLF trong tên
    const html = wpEval(`$p = get_post( ${id} ); ob_start(); xdj_core_inquiry_meta_box_render( $p ); echo ob_get_clean();`);
    expect(html, 'meta box admin').not.toMatch(/<script|<img|<b>/i);
    expect(html).toContain('<table');
    // email
    await expect.poll(() => mailFiles().length).toBeGreaterThan(mailsBefore.length);
    const mail = mailFiles().filter((m) => !mailsBefore.includes(m)).map(readMail).join('\n=====\n');
    expect(mail).not.toMatch(/<script|<img|<b>/i);
    const headers = mail.split(/\r?\n\r?\n/)[0];
    expect(headers).not.toMatch(/^Bcc:/im);
    expect((headers.match(/^Subject:/gim) || []).length).toBe(1);
    expect(headers).toMatch(/^Reply-To: eve@example\.com/m);
    console.log('XSS contact: id=' + id + ' title=' + title);
  });

  test('CR-01.2-QC | newsletter: rỗng/sai email → lỗi; honeypot và quá nhanh → không bản ghi; email trùng (khác hoa/thường) → "You\'re on the list", không thêm bản ghi, không thêm email', async ({ page }) => {
    const existing = wp('post list --post_type=xdj_inquiry --post_status=private --meta_key=xdj_inquiry_type --meta_value=newsletter --field=ID --posts_per_page=1');
    expect(existing).toMatch(/^\d+$/);
    const email = wp(`post meta get ${existing} xdj_inquiry_email`);
    const before = inquiryCount();
    const mails = mailFiles().length;
    const sub = async (v: string, opts: { wait?: boolean; hp?: boolean } = {}) => {
      await page.goto('/');
      if (opts.wait !== false) await trap(page);
      await page.locator('#xdj-sub-email').scrollIntoViewIfNeeded();
      await page.fill('#xdj-sub-email', v);
      if (opts.hp) await page.evaluate(() => { (document.querySelector('#xdj-subscribe-form [name="xdj_website"]') as HTMLInputElement).value = 'x'; });
      await page.click('#xdj-subscribe-form button[type="submit"]');
      await page.waitForURL(/xdj_status=/);
    };
    await sub('');
    await expect(page.locator('#xdj-sub-email-err')).toContainText('Please enter your email');
    await sub('not-an-email');
    await expect(page.locator('#xdj-sub-email-err')).toContainText('valid email');
    await expect(page.locator('#xdj-sub-email')).toHaveValue('not-an-email');
    await sub('x@y.com', { wait: false });
    // BOT-05: too fast = silent block, normal thank-you, nothing saved (checked by inquiryCount below).
    await expect(page.locator('#xdj-sub-status')).toContainText('Thank you');
    expect(inquiryCount(), 'quá nhanh: không bản ghi').toBe(before);
    await sub('bot-' + Date.now() + '@example.com', { hp: true });
    expect(inquiryCount()).toBe(before);
    await sub(email.toUpperCase());
    await expect(page.locator('#xdj-sub-status')).toContainText("You're on the list");
    await sub(email);
    await expect(page.locator('#xdj-sub-status')).toContainText("You're on the list");
    expect(inquiryCount(), 'trùng email không tạo bản ghi').toBe(before);
    expect(wp(`post list --post_type=xdj_inquiry --post_status=private --meta_key=xdj_inquiry_email --meta_value=${email} --format=count`)).toBe('1');
    expect(mailFiles().length, 'trùng email không gửi thêm mail').toBe(mails);
  });

  test('CR-01.6-QC | quote biên: ngày quá khứ, quá 2 năm, định dạng sai, adults 0/13, days 0/31, children 9, phone sai, email sai, notes > 1500, thiếu consent → lỗi tiếng Anh, giữ giá trị, không bản ghi', async ({ page }) => {
    const before = inquiryCount();
    const mails = mailFiles().length;
    const cases: Array<[string, Record<string, string | boolean>, string, RegExp]> = [
      ['quá khứ', { start: '2020-01-15' }, '#xdj-quote-start-date-err', /in the past/],
      ['hôm qua', { start: future(-1) }, '#xdj-quote-start-date-err', /in the past/],
      ['> 2 năm', { start: future(900) }, '#xdj-quote-start-date-err', /two years/],
      ['ngày sai', { start: '2027-02-30' }, '#xdj-quote-start-date-err', /YYYY-MM-DD|choose|date/],
      ['adults 0', { adults: '0' }, '#xdj-quote-adults-err', /at least 1 adult/],
      ['adults 13', { adults: '13' }, '#xdj-quote-adults-err', /at least 1 adult/],
      ['adults âm', { adults: '-2' }, '#xdj-quote-adults-err', /adult/],
      ['days 0', { days: '0' }, '#xdj-quote-days-err', /between 1 and 30/],
      ['days 31', { days: '31' }, '#xdj-quote-days-err', /between 1 and 30/],
      ['children 9', { children: '9' }, '#xdj-quote-children-err', /0 to 8/],
      ['phone sai', { phone: 'call-me' }, '#xdj-quote-phone-err', /7 to 20/],
      ['email sai', { email: 'nope@' }, '#xdj-quote-email-err', /valid email/],
      ['tên 1 ký tự', { name: 'Q' }, '#xdj-quote-name-err', /between 2 and 80/],
      ['notes 1501', { notes: 'n'.repeat(1501) }, '#xdj-quote-notes-err', /too long/],
      ['thiếu consent', { consent: false }, '#xdj-quote-consent-err', /privacy policy/],
    ];
    for (const [label, o, sel, re] of cases) {
      await submitQuote(page, o);
      await expect(page.locator('#xdj-quote-status'), label).toContainText(/check the fields/i);
      await expect(page.locator(sel), label).toContainText(re);
      await expect(page.locator(sel.replace('-err', ''))).toHaveAttribute('aria-describedby', new RegExp(sel.slice(1)));
      if (!('name' in o)) await expect(page.locator('#xdj-quote-name'), `${label} giữ tên`).toHaveValue('Quinn Tester');
    }
    expect(inquiryCount(), 'không bản ghi nào').toBe(before);
    expect(mailFiles().length).toBe(mails);
  });

  test('CR-01.6-QC | quote: destination_id giả / draft / không phải destination / 0 / honeypot / nonce của form khác → bị từ chối, không bản ghi', async ({ page }) => {
    const before = inquiryCount();
    const draft = wp('post list --post_type=destination --post_status=draft --field=ID --posts_per_page=1');
    const aPost = wp('post list --post_type=post --post_status=publish --field=ID --posts_per_page=1');
    expect(draft).toMatch(/^\d+$/);
    for (const bad of [draft, '999999', aPost, '0', 'abc']) {
      await submitQuote(page, {}, async () => { await page.evaluate((v) => { (document.querySelector('#xdj-quote-form [name="destination_id"]') as HTMLInputElement).value = v; }, bad); });
      await expect(page.locator('#xdj-quote-status'), `destination_id=${bad}`).toContainText('not available for quotes');
    }
    // honeypot
    await submitQuote(page, {}, async () => { await page.evaluate(() => { (document.querySelector('#xdj-quote-form [name="xdj_website"]') as HTMLInputElement).value = 'spam'; }); });
    // nonce của form khác (contact) tráo vào form quote
    const contactNonce = await (async () => {
      await page.goto('/contact/');
      return page.locator('#xdj-contact-form [name="_xdj_nonce"]').inputValue();
    })();
    await submitQuote(page, {}, async () => { await page.evaluate((n) => { (document.querySelector('#xdj-quote-form [name="_xdj_nonce"]') as HTMLInputElement).value = n; }, contactNonce); });
    await expect(page.locator('#xdj-quote-status')).toContainText('session has expired');
    // timestamp giả mạo → coi như bot
    await submitQuote(page, {}, async () => { await page.evaluate(() => { (document.querySelector('#xdj-quote-form [name="xdj_ts"]') as HTMLInputElement).value = '1.deadbeefdeadbeef'; }); });
    expect(inquiryCount()).toBe(before);
  });

  test('CR-01.6-QC | quote hợp lệ có XSS trong Name/Notes (UI) → ref XDJ-<năm><ID>, tính lại phía server, thẻ bị loại ở bản ghi/email/meta box; không email cho khách', async ({ page }) => {
    const hanoi = wp('post list --post_type=destination --name=hanoi --field=ID');
    const before = inquiryCount();
    const mailsBefore = mailFiles();
    await submitQuote(page, {
      name: 'Xena <script>alert(1)</script>Quote',
      email: 'xena.quote@example.com', phone: '(+84) 90-123 4567', days: '3', adults: '3', children: '2',
      notes: 'Vegetarian <img src=x onerror=alert(2)> please <script>alert(3)</script> and "quotes" & ampersands',
    }, async () => {
      // cố tình sửa ước tính phía client: server phải tính lại
      await page.evaluate(() => { const e = document.querySelector('#xdj-quote-estimate'); if (e) e.textContent = 'Estimated from $1'; });
      await page.check('#xdj-quote-int-food'); await page.check('#xdj-quote-int-nature');
    });
    await expect(page).toHaveURL(/xdj_status=sent.*xdj_ref=XDJ-\d+/);
    const ref = new URL(page.url()).searchParams.get('xdj_ref')!;
    await expect(page.locator('#xdj-quote-status')).toContainText(ref);
    expect(ref).toMatch(new RegExp(`^XDJ-${new Date().getFullYear()}\\d+$`));
    expect(inquiryCount()).toBe(before + 1);
    const id = wp(`post list --post_type=xdj_inquiry --post_status=private --meta_key=xdj_inquiry_ref --meta_value=${ref} --field=ID`);
    expect(ref.endsWith(id)).toBe(true);
    expect(wp(`post meta get ${id} xdj_inquiry_destination_id`)).toBe(hanoi);
    // 45 × 3 ngày × (3 + 0,5×2) = 540
    expect(wp(`post meta get ${id} xdj_inquiry_estimate`)).toBe('540');
    const dump = wp(`post meta list ${id} --format=json`) + wp(`post get ${id} --field=post_title`);
    expect(dump).not.toMatch(/<script|<img|onerror=\w*>/i);
    const html = wpEval(`ob_start(); xdj_core_inquiry_meta_box_render( get_post( ${id} ) ); echo ob_get_clean();`);
    expect(html).not.toMatch(/<script|<img/i);
    expect(html).toContain('Xena');
    await expect.poll(() => mailFiles().length).toBeGreaterThan(mailsBefore.length);
    const newMails = mailFiles().filter((m) => !mailsBefore.includes(m)).map(readMail);
    expect(newMails.length, 'chỉ 1 email (cho admin)').toBe(1);
    expect(newMails[0]).not.toMatch(/<script|<img/i);
    expect(newMails[0]).toMatch(/^To: owner@/m); // admin, không phải khách
    expect(newMails[0]).not.toMatch(/^To:.*xena\.quote@example\.com/m);
    expect(newMails[0]).toContain('$540');
    expect(newMails[0]).toContain(ref);
    console.log(`XSS quote: id=${id} ref=${ref}`);
  });

  test('CR-01-QC | tham số GET độc hại không thực thi/không lộ: xdj_ref chứa <script>, xdj_token giả, xdj_status lạ; bản ghi không truy cập công khai', async ({ page, request }) => {
    const dialogs: string[] = [];
    page.on('dialog', (d) => { dialogs.push(d.message()); d.dismiss(); });
    for (const q of [
      '?xdj_status=sent&xdj_form=quote&xdj_ref=%22%3E%3Cscript%3Ealert(1)%3C/script%3E',
      '?xdj_status=error&xdj_form=quote&xdj_token=%27%22%3E%3Csvg/onload=alert(1)%3E',
      '?xdj_status=%3Cscript%3Ealert(1)%3C/script%3E&xdj_form=contact',
    ]) {
      const res = await page.goto('/destinations/hanoi/' + q + '#quote');
      expect(res!.status()).toBe(200);
      expect(await page.locator('#quote script, #quote svg[onload]').count()).toBe(0);
    }
    await page.goto('/destinations/hanoi/?xdj_status=sent&xdj_form=quote&xdj_ref=%22%3E%3Cscript%3Ealert(1)%3C/script%3E');
    expect(dialogs).toEqual([]);
    const ids = wp('post list --post_type=xdj_inquiry --post_status=any --field=ID').split('\n');
    for (const id of ids.slice(0, 4)) {
      for (const u of [`/?p=${id}`, `/?post_type=xdj_inquiry&p=${id}`]) {
        const r = await request.get(u, { failOnStatusCode: false, maxRedirects: 0 });
        const body = await r.text();
        expect(body, u).not.toMatch(/Sam Quote|Linh Test|Xena|@example\.com/);
      }
    }
    expect((await request.get('/wp-json/wp/v2/xdj_inquiry', { failOnStatusCode: false })).status()).toBe(404);
  });

  test('CR-01-QC | giới hạn tần suất: tối đa 5 lần hợp lệ / 10 phút / IP; lần vượt bị chặn bằng thông báo tiếng Anh, mọi form đều bị chặn, không tạo bản ghi (CHẠY CUỐI CÙNG)', async ({ page }) => {
    const before = inquiryCount();
    let accepted = 0;
    let blockedAt = 0;
    for (let i = 1; i <= 7; i++) {
      await submitContact(page, { name: `Rate Tester ${i}`, email: `rate${i}-${Date.now()}@example.com`, message: `${longMsg} Attempt ${i}.`, consent: true });
      const status = await page.locator('#xdj-contact-status').innerText();
      if (/Too many messages/.test(status)) { blockedAt = i; break; }
      expect(status).toContain('Thank you');
      accepted++;
    }
    expect(blockedAt, 'phải bị chặn trong ≤ 6 lần gửi hợp lệ').toBeGreaterThan(0);
    expect(accepted).toBeLessThanOrEqual(5);
    expect(inquiryCount()).toBe(before + accepted);
    await expect(page.locator('#xdj-contact-name')).toHaveValue(/Rate Tester/); // giữ giá trị khi bị chặn
    // form khác cũng bị chặn (cùng khóa IP băm)
    const mails = mailFiles().length;
    await page.goto('/');
    await trap(page);
    await page.locator('#xdj-sub-email').scrollIntoViewIfNeeded();
    await page.fill('#xdj-sub-email', `rate-sub-${Date.now()}@example.com`);
    await page.click('#xdj-subscribe-form button[type="submit"]');
    await page.waitForURL(/xdj_status=error/);
    await expect(page.locator('#xdj-sub-status')).toContainText('Too many');
    expect(inquiryCount()).toBe(before + accepted);
    expect(mailFiles().length).toBe(mails);
    console.log(`rate limit: ${accepted} lần hợp lệ trong lượt này, bị chặn ở lần ${blockedAt}`);
    // khóa không lưu IP thô
    const opts = wp('option list --search="_transient_xdj_rl_*" --fields=option_name --format=csv');
    expect(opts).not.toMatch(/\d+\.\d+\.\d+\.\d+/);
    expect(opts).not.toContain('127.0.0.1');
  });
});
