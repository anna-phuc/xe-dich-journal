// xe-dich-journal – QC-BACKEND vòng 3: hộp SEO (post/page/destination), Settings (lưu hợp lệ/sai), Customizer Logo. Cookie tạm.
// Settings lưu qua form -> sau chạy phải khôi phục option bằng eval-file (xem báo cáo).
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

out.seo = {};
for (const [label, id] of [['post', 29], ['page', 34], ['destination', 19]]) {
  await step('seo-' + label, async () => {
    await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=edit`);
    await page.waitForSelector('#xdj_seo_title', { state: 'attached', timeout: 90000 });
    await page.evaluate(() => { try { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) { /* none */ } });
    const info = await page.evaluate(() => ({
      titleMax: document.getElementById('xdj_seo_title')?.getAttribute('maxlength'),
      descMax: document.getElementById('xdj_meta_description')?.getAttribute('maxlength'),
      nonce: !!document.querySelector('input[name="xdj_seo_nonce"]'),
      boxTitle: document.querySelector('#xdj_seo .postbox-header h2, #xdj_seo h2')?.textContent?.trim(),
      dupIds: document.querySelectorAll('#xdj_seo_title').length,
    }));
    const box = page.locator('#xdj_seo_title');
    if (!(await box.isVisible())) { await page.locator('button', { hasText: /^Meta Boxes$/ }).first().evaluate((b) => b.click()).catch(() => {}); await box.waitFor({ state: 'visible', timeout: 15000 }).catch(() => {}); }
    info.visible = await box.isVisible();
    await box.scrollIntoViewIfNeeded().catch(() => {});
    await box.fill('x'.repeat(90));
    await page.locator('#xdj_meta_description').fill('y'.repeat(200));
    info.typedTitleLen = (await box.inputValue()).length;
    info.typedDescLen = (await page.locator('#xdj_meta_description').inputValue()).length;
    await page.screenshot({ path: path.join(OUT, `seo-box-${label}.png`) });
    return info;
  });
}

// Settings
const S = (f) => `[name="xdj_site_settings[${f}]"]`;
await step('settings', async () => {
  const r = {};
  await page.goto(`${BASE}/wp-admin/options-general.php?page=xdj-settings`);
  await page.waitForSelector(S('footer_about'), { timeout: 30000 });
  r.h1 = (await page.locator('.wrap h1').first().innerText()).trim();
  r.fields = await page.locator('form[action="options.php"] [name^="xdj_site_settings["]').count();
  r.sections = await page.locator('.xdj-settings-section h2, .xdj-settings-section h3').allInnerTexts();
  r.mediaPicker = await page.locator('.xdj-settings-section button:has-text("image"), .xdj-settings-section button:has-text("Choose"), .xdj-settings-section button:has-text("Select")').allInnerTexts();
  await page.screenshot({ path: path.join(OUT, 'settings-page.png'), fullPage: true });
  const origAbout = await page.inputValue(S('footer_about'));
  const origDemo = await page.inputValue(S('footer_demo'));
  const save = async () => { await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.locator('#submit').click()]); await page.waitForSelector(S('footer_about')); };
  await page.fill(S('footer_about'), 'QC3 admin saved footer intro');
  await save();
  r.validNotice = (await page.locator('#setting-error-settings_updated, .notice-success').first().innerText().catch(() => '')).trim().slice(0, 60);
  r.validSaved = (await page.inputValue(S('footer_about'))) === 'QC3 admin saved footer intro';
  r.frontNew = (await (await ctx.request.get(BASE + '/')).text()).includes('QC3 admin saved footer intro');
  await page.fill(S('footer_demo'), '');
  await save();
  r.invalidNotice = (await page.locator('.notice-error, .error, .settings-error').allInnerTexts()).map((x) => x.replace(/\s+/g, ' ').slice(0, 150));
  r.demoKept = (await page.inputValue(S('footer_demo'))) === origDemo;
  await page.screenshot({ path: path.join(OUT, 'settings-invalid.png') });
  r.frontDemoCount = ((await (await ctx.request.get(BASE + '/')).text()).match(/Portfolio demo website/g) || []).length;
  // XSS thử: script trong đoạn footer, phải bị lọc
  await page.fill(S('footer_about'), 'QC3 <script>alert(1)</script><b>bold</b> end');
  await save();
  r.xssStored = await page.inputValue(S('footer_about'));
  const home = await (await ctx.request.get(BASE + '/')).text();
  r.xssScriptOnFront = home.includes('<script>alert(1)</script>');
  await page.fill(S('footer_about'), origAbout);
  await save();
  r.restoredAbout = (await page.inputValue(S('footer_about'))) === origAbout;
  return r;
});

// Customizer
await step('customizer', async () => {
  await page.goto(`${BASE}/wp-admin/customize.php?return=%2Fwp-admin%2F`);
  await page.waitForSelector('#customize-theme-controls', { timeout: 90000 });
  await page.locator('#accordion-section-title_tagline .accordion-section-title').click();
  await page.locator('#customize-control-custom_logo').waitFor({ timeout: 15000 }).catch(() => {});
  const r = { logoControl: (await page.locator('#customize-control-custom_logo').count()) > 0, label: await page.locator('#customize-control-custom_logo .customize-control-title').first().innerText().catch(() => null), siteTitle: await page.inputValue('#_customize-input-blogname').catch(() => null) };
  await page.screenshot({ path: path.join(OUT, 'customizer-logo.png') });
  return r;
});
out.consoleErrors = sink.console;
out.failed = sink.failed.filter((x) => !/ERR_ABORTED/.test(x));
console.log(JSON.stringify(out, null, 1));
await browser.close();
