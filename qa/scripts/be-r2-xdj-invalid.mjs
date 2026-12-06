// QC-BACKEND vòng 2 – XDJ: lưu giá trị sai (dòng demo rỗng) → phải có thông báo lỗi của Settings API và giữ giá trị cũ.
import { launch, login } from './be-r2-lib.mjs';
const BASE = 'http://localhost:8883';
const browser = await launch();
const page = await (await browser.newContext()).newPage();
await login(page, BASE);
const S = (f) => `[name="xdj_site_settings[${f}]"]`;
await page.goto(BASE + '/wp-admin/options-general.php?page=xdj-settings');
const before = await page.inputValue(S('footer_demo'));
await page.fill(S('footer_demo'), '');
await Promise.all([page.waitForURL(/settings-updated/), page.click('#submit')]);
await page.waitForSelector('.wrap');
const msgs = await page.locator('.wrap .settings-error, .wrap .notice').allInnerTexts();
console.log(JSON.stringify({ url: page.url().replace(BASE, ''), msgs: msgs.map((m) => m.replace(/\s+/g, ' ').trim().slice(0, 140)) }, null, 1));
await page.goto(BASE + '/wp-admin/options-general.php?page=xdj-settings');
console.log('kept old demo value:', (await page.inputValue(S('footer_demo'))) === before);
await browser.close();
