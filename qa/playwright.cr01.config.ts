import base from './playwright.chrome.config';
import { defineConfig } from '@playwright/test';

// CR-01 (xe-dich-journal) – spec riêng của Builder, không thay test của QA.
// Chạy: cd qa && SITE=xe-dich-journal npx playwright test -c playwright.cr01.config.ts
// Lưu ý: mỗi lượt chạy tạo 3 bản ghi xdj_inquiry (private) + 3 email trong runtime/mail/ (giới hạn 5 lần gửi / 10 phút / IP).
export default defineConfig({
  ...base,
  testMatch: [/xe-dich-journal-cr01\.spec\.ts$/],
  outputDir: './artifacts/xe-dich-journal/cr01-results',
  reporter: [['list']],
  workers: 1,
  projects: (base.projects ?? []).filter((p) => p.name !== 'wide-1920'),
});
