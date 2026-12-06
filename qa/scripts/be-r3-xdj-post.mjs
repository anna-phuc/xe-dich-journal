// xe-dich-journal – QC-BACKEND vòng 3: editor bài #29 (trip-info-box/trip-fact) và Contact #34 (token). KHÔNG lưu.
// Dùng: node scripts/be-r3-xdj-post.mjs 29|34
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';
import { launch, watch } from './be-r2-lib.mjs';
import { cookieLogin } from '../helpers/wp-cookie-login.mjs';
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const BASE = 'http://localhost:8883';
const ID = process.argv[2];
const EXPECT = process.argv[3] || '';
const OUT = path.join(__dirname, '..', 'artifacts', 'xe-dich-journal', 'be-r3');
fs.mkdirSync(OUT, { recursive: true });
const browser = await launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
await cookieLogin(ctx, 'xe-dich-journal');
const page = await ctx.newPage();
const sink = { console: [], failed: [] };
watch(page, sink);
page.on('dialog', (d) => d.accept().catch(() => {}));
const out = { id: ID };
const step = async (name, fn) => { try { out[name] = await fn(); } catch (e) { out[name] = 'ERR ' + e.message.split('\n')[0].slice(0, 300); } };
await page.goto(`${BASE}/wp-admin/post.php?post=${ID}&action=edit`, { waitUntil: 'load' });
await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length > 0 && document.querySelector('iframe[name="editor-canvas"]'), null, { timeout: 90000 });
await page.evaluate(() => { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); });
const root = page.frameLocator('iframe[name="editor-canvas"]');
await root.locator('.wp-block').first().waitFor({ timeout: 60000 });
await page.waitForTimeout(3000);
const tree = () => page.evaluate(() => {
  const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); }); walk(wp.data.select('core/block-editor').getBlocks());
  const count = {}; all.forEach((b) => { count[b.name] = (count[b.name] || 0) + 1; });
  return { total: all.length, invalid: all.filter((b) => !b.isValid).length, coreHtml: all.filter((b) => b.name === 'core/html').length, count };
});
out.tree = await tree();
out.dirty = await page.evaluate(() => wp.data.select('core/editor').isEditedPostDirty());
out.notices = await page.evaluate(() => wp.data.select('core/notices').getNotices().map((n) => n.content));
out.invalidPanel = await root.locator('.has-warning, .block-editor-warning').count();
await step('css', () => page.frame({ name: 'editor-canvas' }).evaluate(() => {
  let theme = 0; let rules = 0;
  for (const s of document.styleSheets) { try { for (const r of s.cssRules) { rules++; if (/xdj-featured|xdj-trip-box|xdj-card|xdj-section/.test(r.cssText)) theme++; } } catch (e) { /* cross-origin */ } }
  const h1 = document.querySelector('h1');
  return { totalRules: rules, xdjThemeRules: theme, h1Font: h1 ? getComputedStyle(h1).fontFamily.slice(0, 30) : null, rawShortcode: (document.body.innerText.match(/\[xdj_[a-z_]+/g) || []) };
}));
await page.screenshot({ path: path.join(OUT, `post-${ID}-editor-top.png`) });

if (ID === '29') {
  const box = root.locator('[data-type="xdj/trip-info-box"]').first();
  await box.scrollIntoViewIfNeeded();
  const facts = () => page.evaluate(() => { const b = wp.data.select('core/block-editor').getBlocks(); let n = 0; const w = (l) => l.forEach((x) => { if (x.name === 'xdj/trip-fact') n++; w(x.innerBlocks); }); w(b); return n; });
  const attrs = () => page.evaluate(() => { const all = []; const w = (l) => l.forEach((x) => { all.push(x); w(x.innerBlocks); }); w(wp.data.select('core/block-editor').getBlocks()); return all.filter((x) => x.name.startsWith('xdj/trip')).map((x) => JSON.stringify(x.attributes)); });
  await step('boxDom', () => box.evaluate((n) => ({ cls: n.className, editables: n.querySelectorAll('[contenteditable="true"]').length, text: n.innerText.replace(/\s+/g, ' ').slice(0, 200) })));
  await page.screenshot({ path: path.join(OUT, 'post-29-trip-box.png') });
  await step('typeTitle', async () => { const ed = box.locator('[contenteditable="true"]').first(); await ed.click(); await page.keyboard.press('End'); await page.keyboard.type(' ZQT'); return (await ed.innerText()); });
  await step('typeFactValue', async () => {
    const f = box.locator('[data-type="xdj/trip-fact"]').first();
    const eds = f.locator('[contenteditable="true"]');
    const n = await eds.count();
    await eds.nth(n - 1).click(); await page.keyboard.press('End'); await page.keyboard.type(' ZQV');
    let l = null;
    if (n > 1) { await eds.nth(0).click(); await page.keyboard.press('End'); await page.keyboard.type('Z'); l = await eds.nth(0).innerText(); }
    return { editables: n, text: (await f.innerText()).replace(/\s+/g, ' '), label: l };
  });
  out.factAttrsAfterType = await attrs();
  await page.screenshot({ path: path.join(OUT, 'post-29-trip-typed.png') });
  await step('addFact', async () => {
    const before = await facts();
    const appender = box.locator('button.block-editor-button-block-appender, .block-list-appender button').last();
    const found = await appender.count();
    await appender.click({ force: true });
    await page.waitForTimeout(800);
    // nếu hiện inserter popup, chọn "Trip fact"
    const item = page.locator('.block-editor-block-types-list__item', { hasText: /Trip fact/ }).first();
    if (await item.count()) await item.click();
    await page.waitForTimeout(800);
    await page.screenshot({ path: path.join(OUT, 'post-29-fact-added.png') });
    return { found, before, after: await facts(), label: await appender.getAttribute('aria-label').catch(() => null) };
  });
  await step('deleteFact', async () => {
    const before = await facts();
    await page.evaluate(() => { const all = []; const w = (l) => l.forEach((x) => { all.push(x); w(x.innerBlocks); }); w(wp.data.select('core/block-editor').getBlocks()); const f = all.filter((x) => x.name === 'xdj/trip-fact'); wp.data.dispatch('core/block-editor').selectBlock(f[f.length - 1].clientId); });
    await page.mouse.move(600, 500); await page.mouse.move(640, 540);
    await page.waitForTimeout(800);
    await page.screenshot({ path: path.join(OUT, 'post-29-fact-selected.png') });
    const tb = page.locator('.block-editor-block-contextual-toolbar, .block-editor-block-toolbar').first();
    const tbText = await tb.locator('button[aria-label]').evaluateAll((bs) => bs.map((b) => b.getAttribute('aria-label')));
    await tb.getByRole('button', { name: 'Options' }).first().click();
    const menu = page.locator('.components-dropdown-menu__menu');
    const items = await menu.getByRole('menuitem').allInnerTexts();
    await page.screenshot({ path: path.join(OUT, 'post-29-fact-options-menu.png') });
    await menu.getByRole('menuitem', { name: /^(Delete|Remove)/ }).first().click();
    await page.waitForTimeout(800);
    return { before, after: await facts(), toolbar: tbText, menu: items };
  });
}

if (ID === '34') {
  const par = root.locator('p', { hasText: /We usually reply/ }).first();
  await par.scrollIntoViewIfNeeded();
  await step('token', async () => {
    const t = par.locator('.xdj-token, [data-xdj-token]').first();
    const found = await t.count();
    const info = await t.evaluate((n) => { const cs = getComputedStyle(n); return { text: n.textContent, bg: cs.backgroundColor, deco: cs.textDecorationLine + ' ' + cs.textDecorationStyle, bb: cs.borderBottomStyle, token: n.getAttribute('data-xdj-token') }; });
    await t.hover();
    await page.waitForTimeout(500);
    const tip = await t.evaluate((n) => { const cs = getComputedStyle(n, '::after'); return { content: cs.content, display: cs.display, opacity: cs.opacity }; });
    await page.screenshot({ path: path.join(OUT, 'contact-token-hover.png') });
    return { found, info, tip, paragraph: (await par.innerText()).replace(/\s+/g, ' ') };
  });
  await step('tokenPopover', async () => {
    await par.click({ position: { x: 5, y: 5 } });
    const t = par.locator('.xdj-token').first();
    const box = await t.boundingBox();
    await page.mouse.click(box.x + box.width / 2, box.y + box.height / 2);
    await page.waitForTimeout(800);
    const pop = await page.locator('.components-popover').allInnerTexts();
    await page.screenshot({ path: path.join(OUT, 'contact-token-popover.png') });
    return pop.map((x) => x.replace(/\s+/g, ' ').slice(0, 200));
  });
  await step('insertRemove', async () => {
    // đặt con trỏ ở cuối đoạn "What to write..." (đoạn đầu), chèn token rồi xóa
    const p0 = root.locator('[data-type="core/paragraph"]').first();
    await p0.scrollIntoViewIfNeeded();
    await p0.click();
    await page.keyboard.press('End');
    await page.mouse.move(600, 500); await page.mouse.move(640, 540);
    await page.waitForTimeout(800);
    out.tbButtons = await page.locator('.block-editor-block-toolbar button[aria-label], .block-editor-block-contextual-toolbar button[aria-label]').evaluateAll((bs) => bs.map((b) => b.getAttribute('aria-label')));
    await page.screenshot({ path: path.join(OUT, 'contact-p0-toolbar.png') });
    const moreBtn = page.locator('.block-editor-block-toolbar').getByRole('button', { name: 'More', exact: true }).first();
    if (await moreBtn.count()) { await moreBtn.click(); out.moreMenu = await page.getByRole('menuitem').allInnerTexts(); }
    const tbBtn =page.locator('.block-editor-block-toolbar').getByRole('button', { name: /Insert value from Site settings/ }).first();
    let vis = await tbBtn.isVisible().catch(() => false);
    if (!vis) {
      const more = page.locator('.block-editor-block-toolbar').getByRole('button', { name: /More|Text/ });
      out.moreCount = await more.count();
    }
    vis = await tbBtn.isVisible().catch(() => false);
    if (!vis) {
      const more = page.locator('.block-editor-block-toolbar button[aria-label="More"], .block-editor-block-toolbar button[aria-label="More rich text controls"]').first();
      if (await more.count()) await more.click();
    }
    await page.locator('button[aria-label*="Insert value from Site settings"], [role="menuitem"]:has-text("Insert value from Site settings")').first().click();
    const items = await page.getByRole('menuitem').allInnerTexts();
    await page.screenshot({ path: path.join(OUT, 'contact-token-insert-menu.png') });
    await page.getByRole('menuitem', { name: /Contact reply time/ }).first().click();
    await page.waitForTimeout(600);
    const count1 = await p0.locator('.xdj-token').count();
    const html1 = await p0.innerHTML();
    await page.screenshot({ path: path.join(OUT, 'contact-token-inserted.png') });
    // xóa: Backspace theo độ dài giá trị
    const len = await p0.locator('.xdj-token').last().innerText();
    await p0.click({ position: { x: 5, y: 5 } });
    await page.frame({ name: 'editor-canvas' }).evaluate(() => { const t = document.querySelector('[data-type="core/paragraph"] .xdj-token'); const tn = t.firstChild; const r = document.createRange(); r.setStart(tn, tn.length); r.setEnd(tn, tn.length); const s = getSelection(); s.removeAllRanges(); s.addRange(r); });
    for (let i = 0; i < len.length; i++) await page.keyboard.press('Backspace');
    await page.waitForTimeout(400);
    const count2 = await p0.locator('.xdj-token').count();
    out.htmlAfterRemove = (await p0.innerHTML()).slice(-200);
    return { menu: items.filter((x) => !/Comments|About WordPress|Howdy/.test(x)).slice(0, 12), tokenCountAfterInsert: count1, htmlTail: html1.slice(-170), removedLen: len.length, tokenCountAfterRemove: count2, serializeContainsToken: await page.evaluate(() => wp.data.select('core/editor').getEditedPostContent().includes('data-xdj-token')) };
  });
  await step('contactFormBlock', async () => {
    const b = root.locator('[data-type="xdj/contact-form"]').first();
    await b.scrollIntoViewIfNeeded();
    await page.waitForTimeout(1500);
    await page.screenshot({ path: path.join(OUT, 'contact-form-block.png') });
    return b.evaluate((n) => ({ inputs: n.querySelectorAll('input,textarea,select').length, text: n.innerText.replace(/\s+/g, ' ').slice(0, 120) }));
  });
  if (EXPECT) {
    await step('expectedValue', async () => {
      const text = await root.locator('p', { hasText: /We usually reply/ }).first().innerText();
      return { expect: EXPECT, found: text.includes(EXPECT), text: text.replace(/\s+/g, ' ').slice(0, 120), dirty: await page.evaluate(() => wp.data.select('core/editor').isEditedPostDirty()) };
    });
  }
}
out.finalTree = await tree();
out.consoleErrors = sink.console;
out.failed = sink.failed.filter((x) => !/ERR_ABORTED/.test(x));
console.log(JSON.stringify(out, null, 1));
await browser.close();
