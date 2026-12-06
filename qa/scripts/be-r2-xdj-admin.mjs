// QC-BACKEND vòng 2 – XDJ: trang Settings, editor Home + 2 synced pattern (KHÔNG bấm Update/Publish).
import { launch, watch, login } from './be-r2-lib.mjs';
const BASE = 'http://localhost:8883';
const out = {};
const browser = await launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
const sink = { console: [], failed: [] };
watch(page, sink);
out.login = await login(page, BASE);

// ---- Settings
const S = (f) => `[name="xdj_site_settings[${f}]"]`;
await page.goto(BASE + '/wp-admin/options-general.php?page=xdj-settings');
out.settingsH1 = (await page.locator('.wrap h1').first().innerText()).trim();
const origAbout = await page.inputValue(S('footer_about'));
const origDemo = await page.inputValue(S('footer_demo'));
out.fieldsFound = await page.locator('form[action="options.php"] [name^="xdj_site_settings["]').count();

// 1) hợp lệ
await page.fill(S('footer_about'), 'QC2 admin saved footer intro');
await Promise.all([page.waitForURL(/settings-updated=true/), page.click('#submit')]);
out.validNotice = (await page.locator('#setting-error-settings_updated, .notice-success').first().innerText().catch(() => '')).trim().slice(0, 80);
out.validFrontHome = (await (await ctx.request.get(BASE + '/')).text()).includes('QC2 admin saved footer intro');
out.validFrontPost = (await (await ctx.request.get(BASE + '/three-days-in-hanoi/')).text()).includes('QC2 admin saved footer intro');

// 2) sai: dòng demo rỗng
await page.goto(BASE + '/wp-admin/options-general.php?page=xdj-settings');
await page.fill(S('footer_demo'), '');
await Promise.all([page.waitForURL(/options-general\.php\?page=xdj-settings/), page.click('#submit')]);
out.invalidNotice = (await page.locator('.notice-error, .error').first().innerText().catch(() => 'NO NOTICE')).trim().replace(/\s+/g, ' ').slice(0, 160);
await page.goto(BASE + '/wp-admin/options-general.php?page=xdj-settings');
out.invalidKeptDemo = (await page.inputValue(S('footer_demo'))) === origDemo;
out.invalidFrontDemoCount = ((await (await ctx.request.get(BASE + '/')).text()).match(/Portfolio demo website/g) || []).length;

// 3) khôi phục
await page.fill(S('footer_about'), origAbout);
await Promise.all([page.waitForURL(/settings-updated=true/), page.click('#submit')]);
out.restoredFront = (await (await ctx.request.get(BASE + '/')).text()).includes(origAbout) && !(await (await ctx.request.get(BASE + '/')).text()).includes('QC2 admin');
out.settingsConsole = [...sink.console];

// ---- Block editor
async function openEditor(id) {
  sink.console.length = 0; sink.failed.length = 0;
  await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=edit`);
  await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks && document.querySelector('.editor-visual-editor, .block-editor-block-list__layout'), null, { timeout: 60000 });
  await page.waitForTimeout(2500); // bắt buộc: trình soạn thảo validate khối bất đồng bộ
  // đóng Welcome guide nếu có
  const close = page.locator('.components-modal__header button[aria-label="Close"], .components-modal__header button[aria-label="Close dialog"]');
  if (await close.count()) await close.first().click().catch(() => {});
  return page.evaluate(() => {
    const all = [];
    const walk = (bs) => bs.forEach((b) => { all.push({ name: b.name, valid: b.isValid }); walk(b.innerBlocks || []); });
    walk(window.wp.data.select('core/block-editor').getBlocks());
    const cats = (window.wp.data.select('core/block-editor').getSettings().__experimentalBlockPatternCategories || []).map((c) => c.label);
    return {
      total: all.length, invalid: all.filter((b) => !b.valid).length, invalidNames: all.filter((b) => !b.valid).map((b) => b.name),
      warningModal: !!document.querySelector('.block-editor-warning'),
      cats, title: window.wp.data.select('core/editor').getEditedPostAttribute('title'),
      dirty: window.wp.data.select('core/editor').isEditedPostDirty(),
    };
  });
}
for (const [label, id] of [['home', 31], ['subscribe-band', 117], ['plan-trip', 118]]) {
  out['editor_' + label] = await openEditor(id);
  out['editor_' + label].consoleErrors = [...sink.console];
  out['editor_' + label].badRequests = sink.failed.filter((x) => !/favicon/.test(x));
  if (label === 'home') {
    // mở trình chèn → tab Patterns → category
    await page.click('button[aria-label="Block Inserter"], button[aria-label="Toggle block inserter"]').catch(() => {});
    await page.getByRole('tab', { name: 'Patterns' }).click().catch(() => {});
    await page.waitForTimeout(800);
    out.inserterHasCategory = await page.getByText('Xê Dịch Journal', { exact: true }).count() > 0;
    out.inserterSynced = await page.getByText('Synced', { exact: false }).count() > 0;
  }
}
out.pageErrorsTotal = sink.console.length;
console.log(JSON.stringify(out, null, 1));
await browser.close();
