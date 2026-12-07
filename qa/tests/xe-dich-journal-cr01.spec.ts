import { test, expect, Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';
import { wp } from '../helpers/wp';

// CR-01 (handoff/CHANGE-REQUEST-01.md) – kiểm các mục "Xong khi". Spec của Builder; không thay test của QA.
// Các test gửi form chỉ chạy ở desktop-1280 (tạo dữ liệu test thật: 3 bản ghi xdj_inquiry private + 3 email local).

const MAIL_DIR = path.join(__dirname, '..', '..', 'runtime', 'mail', 'xe-dich-journal');
const desktopOnly = (name: string) => test.skip(name !== 'desktop-1280', 'gửi form chỉ chạy ở desktop-1280');

const inquiryCount = () => Number(wp('post list --post_type=xdj_inquiry --post_status=private --format=count'));
const mailFiles = () => (fs.existsSync(MAIL_DIR) ? fs.readdirSync(MAIL_DIR).filter((f) => f.endsWith('.eml')) : []);

/** Subject của email (giải mã RFC 2047 =?UTF-8?B|Q?...?=). */
function subjectOf(file: string): string {
  const raw = fs.readFileSync(path.join(MAIL_DIR, file), 'utf8');
  const m = raw.match(/^Subject: (.*(?:\r?\n[ \t].*)*)/m);
  if (!m) return '';
  return m[1].replace(/\r?\n[ \t]/g, ' ').replace(/=\?UTF-8\?([BQ])\?([^?]*)\?=\s*/gi, (_, enc, txt) =>
    enc.toUpperCase() === 'B'
      ? Buffer.from(txt, 'base64').toString('utf8')
      : Buffer.from(txt.replace(/_/g, ' ').replace(/=([0-9A-F]{2})/gi, (_m: string, h: string) => String.fromCharCode(parseInt(h, 16))), 'latin1').toString('utf8'),
  );
}

async function newMail(before: string[]): Promise<string[]> {
  await expect.poll(() => mailFiles().length, { timeout: 10_000 }).toBeGreaterThan(before.length);
  return mailFiles().filter((f) => !before.includes(f)).map(subjectOf);
}

/** Chờ qua bẫy thời gian 3 giây của form. */
const passTimeTrap = (page: Page) => page.waitForTimeout(3500);

test('CR-01.4 | không còn form bình luận, default_comment_status = closed', async ({ request }) => {
  const html = await (await request.get('/three-days-in-hanoi/')).text();
  expect(html.match(/leave a (comment|reply)|id="respond"|comment-form/gi) ?? []).toEqual([]);
  expect(wp('option get default_comment_status')).toBe('closed');
  expect(wp('option get default_ping_status')).toBe('closed');
});

test('CR-01.5 | hero trang chủ cân đối, LCP ảnh không lazy', async ({ page }, info) => {
  await page.goto('/');
  const img = page.locator('.xdj-featured__thumb img');
  await expect(img).toHaveAttribute('fetchpriority', 'high');
  expect(await img.getAttribute('loading')).toBeNull();
  expect(await img.getAttribute('width')).toBeTruthy();
  const m = await page.evaluate(() => {
    const t = document.querySelector('.xdj-featured > div')!.getBoundingClientRect();
    const i = document.querySelector('.xdj-featured__thumb')!.getBoundingClientRect();
    const w = document.querySelector('.xdj-featured')!.closest('.xdj-wrap')!.getBoundingClientRect();
    return { th: t.height, ih: i.height, iw: i.width, ww: w.width, it: i.top, tt: t.top };
  });
  if (info.project.name === 'desktop-1280') {
    expect(m.ih / m.th).toBeGreaterThanOrEqual(0.9);
    expect(m.iw / m.ww).toBeGreaterThanOrEqual(0.45);
  } else {
    // Mobile/tablet: ảnh nằm trên khối chữ, tỉ lệ 4:3.
    expect(m.it).toBeLessThan(m.tt);
    expect(Math.abs(m.iw / m.ih - 4 / 3)).toBeLessThan(0.02);
  }
});

test('CR-01.2 | Subscribe: input và nút cùng hàng, cùng chiều cao ≥ 48px, label phía trên', async ({ page }) => {
  await page.goto('/');
  const input = page.locator('#xdj-sub-email');
  const button = page.locator('#xdj-subscribe-form button[type="submit"]');
  await input.scrollIntoViewIfNeeded();
  const a = (await input.boundingBox())!;
  const b = (await button.boundingBox())!;
  expect(Math.abs(a.y - b.y)).toBeLessThanOrEqual(2);
  expect(Math.abs(a.height - b.height)).toBeLessThanOrEqual(2);
  expect(a.height).toBeGreaterThanOrEqual(48);
  const label = (await page.locator('label[for="xdj-sub-email"]').boundingBox())!;
  expect(label.y + label.height).toBeLessThanOrEqual(a.y + 1);
  await expect(page.locator('#xdj-subscribe')).toContainText("We'll only use your email to send the newsletter.");
  await expect(page.locator('#xdj-subscribe')).not.toContainText('Demo form');
});

test('CR-01.2 | Subscribe lưu 1 bản ghi; gửi lại cùng email không tạo thêm', async ({ page }, info) => {
  desktopOnly(info.project.name);
  const email = `cr01-sub-${Date.now()}@example.com`;
  const byEmail = () => wp(`post list --post_type=xdj_inquiry --post_status=private --meta_key=xdj_inquiry_email --meta_value=${email} --format=count`);
  const mailBefore = mailFiles();

  for (let round = 1; round <= 2; round++) {
    await page.goto('/');
    await passTimeTrap(page);
    await page.fill('#xdj-sub-email', email);
    await page.click('#xdj-subscribe-form button[type="submit"]');
    await expect(page).toHaveURL(/xdj_status=sent.*#xdj-subscribe/);
    await expect(page.locator('#xdj-sub-status')).toContainText("You're on the list");
    expect(byEmail()).toBe('1');
  }
  const subjects = await newMail(mailBefore);
  expect(subjects.filter((s) => s === '[Xê Dịch Journal] New subscriber')).toHaveLength(1);
});

test('CR-01.1 | Contact: gửi hợp lệ → Thank you, +1 bản ghi, email đúng subject', async ({ page }, info) => {
  desktopOnly(info.project.name);
  const before = inquiryCount();
  const mailBefore = mailFiles();
  await page.goto('/contact/');
  await passTimeTrap(page);
  await page.fill('#xdj-contact-name', 'Linh Test');
  await page.fill('#xdj-contact-email', 'linh.test@example.com');
  await page.selectOption('#xdj-contact-topic', 'trip');
  await page.fill('#xdj-contact-message', 'Is the night train from Hanoi to Lao Cai still running in the rainy season?');
  await page.check('#xdj-contact-consent');
  await page.click('#xdj-contact-form button[type="submit"]');
  await expect(page).toHaveURL(/xdj_status=sent.*#contact-form/);
  await expect(page.locator('#xdj-contact-status[role="status"]')).toContainText('Thank you');
  expect(inquiryCount()).toBe(before + 1);
  const subjects = await newMail(mailBefore);
  expect(subjects).toContain('[Xê Dịch Journal] New contact message from Linh Test');
});

test('CR-01.1 | Contact: thiếu tên + email sai → lỗi tiếng Anh cạnh trường, không tạo bản ghi; honeypot → không tạo', async ({ page }, info) => {
  desktopOnly(info.project.name);
  const before = inquiryCount();
  await page.goto('/contact/');
  await passTimeTrap(page);
  await page.fill('#xdj-contact-email', 'not-an-email');
  await page.fill('#xdj-contact-message', 'Short');
  await page.click('#xdj-contact-form button[type="submit"]');
  await expect(page).toHaveURL(/xdj_status=error/);
  await expect(page.locator('#xdj-contact-name-err')).toHaveText('Please enter your name.');
  await expect(page.locator('#xdj-contact-email-err')).toContainText('valid email address');
  await expect(page.locator('#xdj-contact-email')).toHaveAttribute('aria-describedby', /xdj-contact-email-err/);
  await expect(page.locator('#xdj-contact-email')).toHaveValue('not-an-email'); // giữ giá trị đã nhập
  await expect(page.locator('#xdj-contact-consent-err')).toBeVisible();
  expect(inquiryCount()).toBe(before);

  await page.goto('/contact/');
  await passTimeTrap(page);
  await page.fill('#xdj-contact-name', 'Spam Bot');
  await page.fill('#xdj-contact-email', 'bot@example.com');
  await page.fill('#xdj-contact-message', 'Buy cheap things now, best prices, click the link.');
  await page.check('#xdj-contact-consent');
  await page.evaluate(() => { (document.querySelector('#xdj-contact-form [name="xdj_website"]') as HTMLInputElement).value = 'http://spam.example'; });
  await page.click('#xdj-contact-form button[type="submit"]');
  await page.waitForLoadState('domcontentloaded');
  expect(inquiryCount()).toBe(before);
});

test('CR-01 nền form | gửi < 3s, nonce sai, return ngoài site, XSS → không tạo bản ghi, thông báo tiếng Anh, escape', async ({ page }, info) => {
  desktopOnly(info.project.name);
  const before = inquiryCount();
  const fill = async () => {
    await page.fill('#xdj-contact-name', 'Tom "Q" <b>bold</b> & Co');
    await page.fill('#xdj-contact-email', 'guard.test@example.com');
    await page.fill('#xdj-contact-message', 'A message that is long enough to pass the length check.');
    await page.check('#xdj-contact-consent');
  };

  // 1) Bẫy thời gian: gửi ngay khi tải trang.
  await page.goto('/contact/');
  await fill();
  await page.click('#xdj-contact-form button[type="submit"]');
  // BOT-05 (2026-12-07): quá nhanh = chặn im lặng, thông báo cảm ơn chung, không bản ghi.
  // Bỏ kỳ vọng "giữ giá trị đã nhập": form được vẽ lại ở trạng thái thành công, không còn giữ giá trị.
  await expect(page.locator('#xdj-contact-status')).toContainText('Thank you');
  expect(inquiryCount(), 'quá nhanh: không bản ghi').toBe(before);
  expect(await page.locator('#xdj-contact-form b').count()).toBe(0);

  // 2) Nonce sai.
  await page.goto('/contact/');
  await fill();
  await page.evaluate(() => { (document.querySelector('#xdj-contact-form [name="_xdj_nonce"]') as HTMLInputElement).value = 'bad'; });
  await passTimeTrap(page);
  await page.click('#xdj-contact-form button[type="submit"]');
  await expect(page.locator('#xdj-contact-status')).toContainText('session has expired');

  // 3) Địa chỉ quay về ngoài site → bị đổi về site.
  await page.goto('/contact/');
  await page.evaluate(() => { (document.querySelector('#xdj-contact-form [name="xdj_return"]') as HTMLInputElement).value = 'https://evil.example/'; });
  await passTimeTrap(page);
  await page.click('#xdj-contact-form button[type="submit"]');
  expect(new URL(page.url()).host).toBe('localhost:8883');

  expect(inquiryCount()).toBe(before);
});

test('CR-01.6 | mọi điểm đến publish có form#xdj-quote-form; /destinations/ có 6 nút Get a quote', async ({ page, request }) => {
  const slugs = wp('post list --post_type=destination --post_status=publish --field=post_name').split('\n').filter(Boolean);
  expect(slugs.length).toBeGreaterThan(0);
  for (const s of slugs) {
    const html = await (await request.get(`/destinations/${s}/`)).text();
    expect(html, s).toContain('id="xdj-quote-form"');
    expect(html, s).toContain('id="quote"');
  }
  await page.goto('/destinations/');
  const buttons = page.locator('.xdj-card__quote');
  await expect(buttons).toHaveCount(6);
  await expect(buttons.first()).toHaveAttribute('href', /\/destinations\/[^/]+\/#quote$/);
  expect(await page.locator('a a').count()).toBe(0);
});

test('CR-01.6 | quote hợp lệ ở Hanoi → ref, bản ghi quote gắn Hanoi, email; ngày quá khứ / adults 0 → lỗi', async ({ page }, info) => {
  desktopOnly(info.project.name);
  const hanoi = wp('post list --post_type=destination --name=hanoi --field=ID');
  const future = new Date(Date.now() + 40 * 86400_000).toISOString().slice(0, 10);
  const before = inquiryCount();
  const mailBefore = mailFiles();

  await page.goto('/destinations/hanoi/');
  // Ước tính JS: 45 × 5 × (2 + 0.5 × 1) = 563
  await page.fill('#xdj-quote-days', '5');
  await page.fill('#xdj-quote-children', '1');
  await expect(page.locator('#xdj-quote-estimate')).toContainText('Estimated from $563');
  await page.fill('#xdj-quote-name', 'Sam Quote');
  await page.fill('#xdj-quote-email', 'sam.quote@example.com');
  await page.fill('#xdj-quote-phone', '+84 90 123 4567');
  await page.fill('#xdj-quote-start-date', future);
  await page.selectOption('#xdj-quote-budget', '500-1000');
  await page.check('#xdj-quote-int-food');
  await page.check('#xdj-quote-consent');
  await passTimeTrap(page);
  await page.click('#xdj-quote-form button[type="submit"]');
  await expect(page).toHaveURL(/xdj_status=sent.*xdj_ref=XDJ-\d+.*#quote/);
  const ref = new URL(page.url()).searchParams.get('xdj_ref')!;
  await expect(page.locator('#xdj-quote-status')).toContainText(ref);
  expect(inquiryCount()).toBe(before + 1);
  const id = wp(`post list --post_type=xdj_inquiry --post_status=private --meta_key=xdj_inquiry_ref --meta_value=${ref} --field=ID`);
  expect(wp(`post meta get ${id} xdj_inquiry_type`)).toBe('quote');
  expect(wp(`post meta get ${id} xdj_inquiry_destination_id`)).toBe(hanoi);
  expect(wp(`post meta get ${id} xdj_inquiry_estimate`)).toBe('563');
  const subjects = await newMail(mailBefore);
  expect(subjects).toContain(`[Xê Dịch Journal] Quote request – Hanoi – ${ref}`);

  // Ngày quá khứ + Adults = 0 → lỗi, không tạo bản ghi.
  await page.goto('/destinations/hanoi/');
  await page.fill('#xdj-quote-name', 'Sam Quote');
  await page.fill('#xdj-quote-email', 'sam.quote@example.com');
  await page.fill('#xdj-quote-start-date', '2020-01-15');
  await page.fill('#xdj-quote-adults', '0');
  await page.check('#xdj-quote-consent');
  await passTimeTrap(page);
  await page.click('#xdj-quote-form button[type="submit"]');
  await expect(page).toHaveURL(/xdj_status=error.*#quote/);
  await expect(page.locator('#xdj-quote-start-date-err')).toContainText('in the past');
  await expect(page.locator('#xdj-quote-adults-err')).toContainText('at least 1 adult');
  await expect(page.locator('#xdj-quote-name')).toHaveValue('Sam Quote');
  expect(inquiryCount()).toBe(before + 1);
});

test('CR-01.3 | reduced motion: mọi .xdj-reveal hiện đủ (opacity 1)', async ({ browser }) => {
  const ctx = await browser.newContext({ reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  for (const u of ['/', '/destinations/', '/destinations/hanoi/', '/three-days-in-hanoi/']) {
    await page.goto(u);
    const hidden = await page.$$eval('.xdj-reveal', (els) => els.filter((e) => getComputedStyle(e).opacity !== '1').length);
    expect(hidden, u).toBe(0);
  }
  await ctx.close();
});

test('CR-01.3 | reveal hiện sau khi cuộn; hero không bị ẩn', async ({ page }) => {
  await page.goto('/');
  expect(await page.locator('.xdj-featured .xdj-reveal, .xdj-featured.xdj-reveal').count()).toBe(0);
  const h = await page.evaluate(() => document.documentElement.scrollHeight);
  for (let y = 0; y <= h; y += 300) {
    await page.evaluate((yy) => window.scrollTo(0, yy), y);
    await page.waitForTimeout(50);
  }
  await page.waitForTimeout(1000);
  const hidden = await page.$$eval('.xdj-reveal', (els) => els.filter((e) => getComputedStyle(e).opacity !== '1').length);
  expect(hidden).toBe(0);
});

test('CR-01.3 | nút Back to top hiện sau 1200px, bấm thì scrollY = 0', async ({ page }) => {
  await page.goto('/three-days-in-hanoi/');
  const btn = page.getByRole('button', { name: 'Back to top' });
  await expect(btn).toBeHidden();
  await page.evaluate(() => window.scrollTo(0, 1200));
  await expect(btn).toBeVisible();
  await btn.click();
  await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
  expect(await page.evaluate(() => document.activeElement?.id)).toBe('main');
});

test('CR-01 | axe: 0 lỗi serious/critical (home, contact, hanoi, destinations)', async ({ page }) => {
  for (const u of ['/', '/contact/', '/destinations/hanoi/', '/destinations/']) {
    await page.goto(u);
    const h = await page.evaluate(() => document.documentElement.scrollHeight);
    for (let y = 0; y <= h; y += 400) {
      await page.evaluate((yy) => window.scrollTo(0, yy), y);
      await page.waitForTimeout(40);
    }
    await page.waitForTimeout(900);
    const axe = await new AxeBuilder({ page }).analyze();
    const bad = axe.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).slice(0, 3).join(', ')}`);
    expect(bad, u).toEqual([]);
  }
});
