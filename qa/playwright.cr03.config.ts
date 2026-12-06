import base from './playwright.chrome.config';
import { defineConfig } from '@playwright/test';

// CR-03 (xe-dich-journal) – spec riêng của Builder, không thay test của QA. Dùng Chrome cài sẵn (channel: 'chrome').
// Chạy: cd qa && SITE=xe-dich-journal npx playwright test -c playwright.cr03.config.ts
// Mỗi lượt: 3 lần gửi ngay (bị chặn, không bản ghi) + 2 lần gửi hợp lệ (quote có JS, contact tắt JS)
// → 2 bản ghi xdj_inquiry (private) + 2 email trong runtime/mail/ (giới hạn 5 lần / 10 phút / IP).
export default defineConfig({
  ...base,
  testMatch: [/xe-dich-journal-cr03\.spec\.ts$/],
  outputDir: './artifacts/xe-dich-journal/cr03-results',
  reporter: [['list']],
  workers: 1,
  fullyParallel: false,
  projects: (base.projects ?? []).filter((p) => p.name === 'desktop-1280'),
});
