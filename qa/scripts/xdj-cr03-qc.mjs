// QC CR-03 xe-dich-journal: ảnh 375/1280 (trang, thông báo chặn, thông báo gửi được), axe reducedMotion, lỗi console.
// Chạy: cd qa && node scripts/xdj-cr03-qc.mjs   (tối đa 1 lượt gửi hợp lệ: quote ở 1280)
import { chromium } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';

const OUT = path.resolve('..', 'sites', 'xe-dich-journal', 'qa', 'cr03');
fs.mkdirSync(OUT, { recursive: true });
const BASE = 'http://localhost:8883';
const future = (d) => new Date(Date.now() + d * 86400_000).toISOString().slice(0, 10);
const errors = [];
const axeOf = async (page, label) => {
  const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice']).analyze();
  const bad = r.violations.filter((v) => ['critical', 'serious'].includes(v.impact));
  const all = r.violations.map((v) => `${v.impact}:${v.id}(${v.nodes.length})`);
  console.log(`AXE ${label}: critical/serious=${bad.length}${all.length ? ' [' + all.join(' ') + ']' : ''}`);
};
const shotEl = async (page, sel, file) => {
  await page.locator(sel).scrollIntoViewIfNeeded();
  await page.waitForTimeout(400);
  await page.screenshot({ path: path.join(OUT, file) });
};

const steps = {
  home: { url: '/', form: '#xdj-subscribe-form', status: '#xdj-sub-status', fill: async (p) => { await p.fill('#xdj-sub-email', `cr03-qc-${Date.now()}@example.com`); } },
  contact: { url: '/contact/', form: '#xdj-contact-form', status: '#xdj-contact-status', fill: async (p) => {
    await p.fill('#xdj-contact-name', 'QC Fast'); await p.fill('#xdj-contact-email', 'qc.fast@example.com');
    await p.fill('#xdj-contact-message', 'Sent immediately on a cached page, should be refused.'); await p.check('#xdj-contact-consent'); } },
  dest: { url: '/destinations/hanoi/', form: '#xdj-quote-form', status: '#xdj-quote-status', fill: async (p) => {
    await p.fill('#xdj-quote-name', 'QC Fast'); await p.fill('#xdj-quote-email', 'qc.fast@example.com');
    await p.fill('#xdj-quote-start-date', future(40)); await p.check('#xdj-quote-consent'); } },
};

const b = await chromium.launch({ channel: 'chrome' });
for (const W of [375, 1280]) {
  const ctx = await b.newContext({ viewport: { width: W, height: 812 }, reducedMotion: 'reduce' });
  for (const [name, s] of Object.entries(steps)) {
    const page = await ctx.newPage();
    page.on('console', (m) => { if (m.type() === 'error') errors.push(`${W} ${name} console: ${m.text()}`); });
    page.on('pageerror', (e) => errors.push(`${W} ${name} pageerror: ${e.message}`));
    page.on('requestfailed', (r) => { if (!/ERR_ABORTED/.test(r.failure()?.errorText ?? '')) errors.push(`${W} ${name} failed ${r.url()}`); });
    await page.request.get(BASE + s.url);
    const res = await page.goto(BASE + s.url, { waitUntil: 'networkidle' });
    console.log(W, name, 'status', res.status(), 'cache:', res.headers()['x-wp-super-cache'] ?? 'none');
    await page.screenshot({ path: path.join(OUT, `${name}-${W}-top.png`) });
    await shotEl(page, s.form, `${name}-${W}-form.png`);
    await s.fill(page);
    await Promise.all([page.waitForURL(/xdj_status=error/), page.click(`${s.form} button[type="submit"]`)]);
    await page.waitForLoadState('networkidle');
    const txt = (await page.locator(s.status).innerText()).replace(/\s+/g, ' ');
    console.log(W, name, 'BLOCKED:', txt);
    await shotEl(page, s.status, `${name}-${W}-blocked.png`);
    await axeOf(page, `${W} ${name} blocked`);
    await page.close();
  }
  await ctx.close();
}

// 1 lượt hợp lệ: quote ở 1280, chờ 3,5 s sau khi có token, rồi chụp + axe thông báo thành công.
{
  const ctx = await b.newContext({ viewport: { width: 1280, height: 900 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  page.on('console', (m) => { if (m.type() === 'error') errors.push(`sent console: ${m.text()}`); });
  await page.goto(BASE + '/destinations/hanoi/', { waitUntil: 'networkidle' });
  await page.waitForFunction(() => /^\d{10}\./.test(document.querySelector('#xdj-quote-form input[name="xdj_ts"]').value));
  await steps.dest.fill(page);
  await page.fill('#xdj-quote-name', 'QC Sent Shot');
  await page.waitForTimeout(3500);
  await page.click('#xdj-quote-form button[type="submit"]');
  await page.waitForURL(/xdj_status=sent/);
  await page.waitForLoadState('networkidle');
  console.log('SENT:', (await page.locator('#xdj-quote-status').innerText()).replace(/\s+/g, ' '), page.url());
  await shotEl(page, '#xdj-quote-status', 'dest-1280-sent.png');
  await axeOf(page, '1280 dest sent');
  await ctx.close();
}
await b.close();
console.log('ERRORS:', errors.length ? errors : 'none');
