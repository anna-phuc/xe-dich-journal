// xe-dich-journal – QC-BACKEND vòng 3: block editor Home #31 (gõ trực tiếp, ảnh hero, shared block, inserter). KHÔNG lưu.
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';
import { launch, watch } from './be-r2-lib.mjs';
import { cookieLogin } from '../helpers/wp-cookie-login.mjs';
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const BASE = 'http://localhost:8883';
const OUT = path.join(__dirname, '..', 'artifacts', 'xe-dich-journal', 'be-r3');
fs.mkdirSync(OUT, { recursive: true });
const browser = await launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
await cookieLogin(ctx, 'xe-dich-journal');
const page = await ctx.newPage();
const sink = { console: [], failed: [] };
watch(page, sink);
page.on('dialog', (d) => d.accept().catch(() => {}));
const out = {};
const step = async (name, fn) => { try { out[name] = await fn(); } catch (e) { out[name] = 'ERR ' + e.message.split('\n')[0].slice(0, 300); } };

await page.goto(`${BASE}/wp-admin/post.php?post=31&action=edit`, { waitUntil: 'load' });
await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length > 0 && document.querySelector('iframe[name="editor-canvas"]'), null, { timeout: 90000 });
await page.evaluate(() => { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); });
const root = page.frameLocator('iframe[name="editor-canvas"]');
await root.locator('.wp-block').first().waitFor({ timeout: 60000 });
await page.waitForTimeout(3000);

const tree = () => page.evaluate(() => {
  const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); }); walk(wp.data.select('core/block-editor').getBlocks());
  return { total: all.length, names: all.map((b) => b.name), invalid: all.filter((b) => !b.isValid).length, coreHtml: all.filter((b) => b.name === 'core/html').length };
});
out.tree = await tree();
out.dirty = await page.evaluate(() => wp.data.select('core/editor').isEditedPostDirty());
out.notices = await page.evaluate(() => wp.data.select('core/notices').getNotices().map((n) => n.content));

await step('css', () => page.frame({ name: 'editor-canvas' }).evaluate(() => {
  const links = [...document.querySelectorAll('link[rel=stylesheet]')].map((l) => l.href);
  const styles = [...document.querySelectorAll('style')].map((s) => s.textContent.length);
  const h1 = document.querySelector('h1');
  return { mainCss: links.filter((l) => /xdj-child|main/.test(l)).map((l) => l.replace(/^.*wp-content/, '')), linkCount: links.length, styleCount: styles.length, h1: h1 ? { font: getComputedStyle(h1).fontFamily.slice(0, 40), size: getComputedStyle(h1).fontSize } : null, bodyBg: getComputedStyle(document.body).backgroundColor, rawShortcode: (document.body.innerText.match(/\[xdj_[a-z_]+/g) || []) };
}));
await page.screenshot({ path: path.join(OUT, 'home-editor-top.png') });
await step('canvasFullShot', async () => { await page.screenshot({ path: path.join(OUT, 'home-editor-1.png') }); return 'ok'; });

// ---- gõ trực tiếp
const typeIn = async (blockSel, idx, text) => {
  const b = root.locator(blockSel).first();
  await b.scrollIntoViewIfNeeded();
  const ed = b.locator('[contenteditable="true"]').nth(idx);
  await ed.click();
  await page.keyboard.press('End');
  await page.keyboard.type(text);
  return (await ed.innerText()).replace(/\s+/g, ' ').slice(0, 80);
};
const attrs = (name) => page.evaluate((n) => { const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); }); walk(wp.data.select('core/block-editor').getBlocks()); const b = all.find((x) => x.name === n); return b ? JSON.stringify(b.attributes).slice(0, 300) : null; }, name);

await step('hero', async () => {
  const b = root.locator('[data-type="xdj/home-hero"]').first();
  const n = await b.locator('[contenteditable="true"]').count();
  const t0 = await typeIn('[data-type="xdj/home-hero"]', 0, ' ZQ1');
  let t1 = null;
  if (n > 1) t1 = await typeIn('[data-type="xdj/home-hero"]', 1, ' ZQ2');
  await page.screenshot({ path: path.join(OUT, 'home-hero-typed.png') });
  return { editables: n, t0, t1, attrs: await attrs('xdj/home-hero') };
});
await step('latest', async () => {
  const n = await root.locator('[data-type="xdj/latest-stories"] [contenteditable="true"]').count();
  const t0 = await typeIn('[data-type="xdj/latest-stories"]', 0, ' ZQ3');
  const t1 = n > 1 ? await typeIn('[data-type="xdj/latest-stories"]', 1, ' ZQ4') : null;
  await page.screenshot({ path: path.join(OUT, 'home-latest-typed.png') });
  return { editables: n, t0, t1, attrs: await attrs('xdj/latest-stories') };
});
await step('destinations', async () => {
  const n = await root.locator('[data-type="xdj/destinations-section"] [contenteditable="true"]').count();
  const t0 = await typeIn('[data-type="xdj/destinations-section"]', 0, ' ZQ5');
  const t1 = n > 1 ? await typeIn('[data-type="xdj/destinations-section"]', 1, ' ZQ6') : null;
  await page.screenshot({ path: path.join(OUT, 'home-destinations-typed.png') });
  return { editables: n, t0, t1, attrs: await attrs('xdj/destinations-section') };
});

// ---- ảnh hero: bấm thẳng vào ảnh
await step('heroImageClick', async () => {
  const b = root.locator('[data-type="xdj/home-hero"]').first();
  await b.scrollIntoViewIfNeeded();
  const thumb = b.locator('a.xdj-featured__thumb[role="button"]').first();
  const found = await thumb.count();
  await thumb.click();
  await page.locator('.media-modal').waitFor({ timeout: 20000 });
  const tabs = await page.locator('.media-modal .media-menu-item').allInnerTexts();
  const lib = page.locator('.media-modal .media-menu-item', { hasText: 'Media Library' });
  if (await lib.count()) await lib.click();
  await page.waitForSelector('.media-modal li.attachment', { timeout: 20000 });
  await page.screenshot({ path: path.join(OUT, 'hero-media-modal-click.png') });
  const before = await b.locator('img').first().getAttribute('src');
  await page.locator('.media-modal li.attachment').nth(3).click();
  await page.locator('.media-modal .media-button-select').first().click();
  await page.waitForFunction((s) => document.querySelector('iframe[name="editor-canvas"]').contentDocument.querySelector('[data-type="xdj/home-hero"] img')?.getAttribute('src') !== s, before, { timeout: 15000 }).catch(() => {});
  const after = await b.locator('img').first().getAttribute('src');
  await page.screenshot({ path: path.join(OUT, 'hero-image-replaced-click.png') });
  return { found, tabs, changed: before !== after, before: before?.split('/').pop(), after: after?.split('/').pop(), attrs: await attrs('xdj/home-hero') };
});
await step('heroToolbarReplace', async () => {
  const b = root.locator('[data-type="xdj/home-hero"]').first();
  await b.click({ position: { x: 4, y: 4 } });
  const rep = page.locator('.block-editor-block-toolbar').getByRole('button', { name: /Replace photo/ }).first();
  const vis = await rep.isVisible().catch(() => false);
  if (!vis) { await page.evaluate(() => { const bl = wp.data.select('core/block-editor').getBlocks().find((x) => x.name === 'xdj/home-hero'); wp.data.dispatch('core/block-editor').selectBlock(bl.clientId); }); }
  await rep.click();
  const items = await page.getByRole('menuitem').allInnerTexts();
  await page.screenshot({ path: path.join(OUT, 'hero-toolbar-replace.png') });
  await page.keyboard.press('Escape');
  return { visible: await rep.count(), menu: items };
});

// ---- subscribe band (shared)
await step('subscribeBand', async () => {
  const b = root.locator('[data-type="xdj/subscribe-band"]').first();
  await b.scrollIntoViewIfNeeded();
  await b.click({ position: { x: 4, y: 4 } });
  await page.evaluate(() => { const bl = wp.data.select('core/block-editor').getBlocks().find((x) => x.name === 'xdj/subscribe-band'); wp.data.dispatch('core/block-editor').selectBlock(bl.clientId); wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block'); });
  await page.waitForTimeout(800);
  const links = await page.locator('.block-editor-block-inspector a, .interface-complementary-area a').evaluateAll((as) => as.map((a) => ({ t: a.innerText.trim(), h: a.getAttribute('href') })).filter((x) => /settings|options-general/i.test(x.h || '')));
  const toolbarLinks = await page.locator('.block-editor-block-toolbar a, .block-editor-block-toolbar button').evaluateAll((as) => as.map((a) => (a.getAttribute('aria-label') || a.innerText || '').trim()).filter(Boolean));
  const dom = await b.evaluate((n) => ({ shared: /Shared/i.test(n.innerText), text: n.innerText.replace(/\s+/g, ' ').slice(0, 160), raw: /\[xdj_/.test(n.innerText) }));
  await page.screenshot({ path: path.join(OUT, 'subscribe-band-sidebar.png') });
  return { links, toolbarLinks, dom };
});

// ---- plan-trip (shared): chèn tạm
await step('planTrip', async () => {
  await page.evaluate(() => { const blk = wp.blocks.createBlock('xdj/plan-trip'); wp.data.dispatch('core/block-editor').insertBlock(blk, 0); wp.data.dispatch('core/block-editor').selectBlock(blk.clientId); wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block'); });
  await page.waitForTimeout(2500);
  const links = await page.locator('.block-editor-block-inspector a, .interface-complementary-area a').evaluateAll((as) => as.map((a) => ({ t: a.innerText.trim(), h: a.getAttribute('href') })).filter((x) => /settings|options-general/i.test(x.h || '')));
  const b = root.locator('[data-type="xdj/plan-trip"]').first();
  await b.scrollIntoViewIfNeeded();
  const dom = await b.evaluate((n) => ({ text: n.innerText.replace(/\s+/g, ' ').slice(0, 200), raw: /\[xdj_/.test(n.innerText) }));
  await page.screenshot({ path: path.join(OUT, 'plan-trip-sidebar.png') });
  return { links, dom };
});

// ---- inserter
await step('inserter', async () => {
  const cats = await page.evaluate(() => wp.blocks.getCategories().map((c) => c.slug + ':' + c.title));
  const types = await page.evaluate(() => wp.blocks.getBlockTypes().filter((b) => b.name.startsWith('xdj/')).map((b) => b.name + '|' + b.category + '|' + (b.example ? 'ex' : 'noex') + '|' + (b.parent ? 'child' : 'top')));
  const patterns = await page.evaluate(async () => { const r = await wp.apiFetch({ path: '/wp/v2/block-patterns/patterns' }); return r.map((p) => p.name + '|' + (p.categories || []).join(',')); });
  const patCats = await page.evaluate(async () => { const r = await wp.apiFetch({ path: '/wp/v2/block-patterns/categories' }); return r.map((c) => c.name + ':' + c.label); });
  await page.getByRole('button', { name: /Block Inserter|Toggle block inserter/ }).first().click();
  await page.waitForSelector('.block-editor-inserter__menu');
  await page.waitForTimeout(800);
  const headers = await page.locator('.block-editor-inserter__panel-title, .block-editor-inserter__panel-header h2').allInnerTexts();
  await page.screenshot({ path: path.join(OUT, 'inserter-blocks.png') });
  const items = await page.locator('.block-editor-block-types-list__item-title').allInnerTexts();
  await page.keyboard.press('Escape');
  return { cats, types, typeCount: types.length, headers: headers.slice(0, 10), visibleItems: items.slice(0, 30), sitePatterns: patterns.filter((x) => /xdj|xe-dich|xê/i.test(x)), patCats: patCats.filter((x) => /xdj|xê|xe/i.test(x)), allPatternCount: patterns.length };
});

out.finalTree = await tree();
out.consoleErrors = sink.console;
out.failed = sink.failed.filter((x) => !/ERR_ABORTED/.test(x));
console.log(JSON.stringify(out, null, 1));
await browser.close();
